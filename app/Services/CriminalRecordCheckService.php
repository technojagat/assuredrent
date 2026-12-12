<?php

namespace App\Services;

use App\Mail\CriminalRecordCheckAdminMail;
use App\Mail\CriminalRecordCheckInvoiceMail;
use App\Mail\CriminalRecordCheckTenantMail;
use App\Models\CredibledWebhookEvent;
use App\Models\CriminalRecordCheck;
use App\Services\Credibled\CredibledClient;
use App\Services\Credibled\CredibledDuplicateException;
use App\Services\Credibled\CredibledException;
use App\Support\Settings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Stripe\Stripe;
use Throwable;

/**
 * add/update by tanmay das 11-12-26: everything that happens to a Canadian Criminal Record Check after checkout:
 * confirming the Stripe payment, the one-time fulfilment (Credibled request + the three emails), and status updates
 * (webhook, "refresh status" button, scheduled sync).
 */
class CriminalRecordCheckService
{
    public function __construct(private CredibledClient $credibled)
    {
    }

    /**
     * Pull the Checkout Session from Stripe and record the payment on the row. Returns true when it is paid.
     * Used by the success redirect (main path) and the scheduled sync (landlord closed the tab after paying).
     */
    public function syncStripeSession(CriminalRecordCheck $check, ?string $sessionId = null): bool
    {
        $sessionId = $sessionId ?: $check->stripe_checkout_session_id;
        if (!$sessionId) {
            return $check->isPaid();
        }

        Stripe::setApiKey(config('stripe.secret'));
        /** @var \Stripe\Checkout\Session $session */
        $session = \Stripe\Checkout\Session::retrieve([
            'id'     => $sessionId,
            'expand' => ['payment_intent.latest_charge'],
        ]);

        // the session must belong to this row -- a session id from the query string is never trusted on its own
        $metaId = (string) ($session->metadata->crc_check_id ?? '');
        if ($metaId !== (string) $check->id) {
            Log::warning('CRC: Stripe session does not belong to this check', ['check_id' => $check->id, 'session' => $session->id]);

            return $check->isPaid();
        }

        $intent = $session->payment_intent;
        $charge = $intent->latest_charge ?? null;
        $paid = ($session->payment_status === 'paid') || (($intent->status ?? null) === 'succeeded');

        $update = [
            'stripe_checkout_session_id' => $session->id,
            'stripe_payment_intent_id'   => $intent->id ?? $check->stripe_payment_intent_id,
            'stripe_charge_id'           => $charge->id ?? $check->stripe_charge_id,
            'stripe_balance_txn_id'      => $charge->balance_transaction ?? $check->stripe_balance_txn_id,
            'payment_method_type'        => $intent->payment_method_types[0] ?? $check->payment_method_type,
            'receipt_url'                => $charge->receipt_url ?? $check->receipt_url,
        ];

        if ($paid) {
            $update['status'] = CriminalRecordCheck::STATUS_SUCCEEDED;
            $update['paid_at'] = $check->paid_at ?: now();
        } elseif ($session->status === 'expired') {
            $update['status'] = 'expired';
        }

        $check->update($update);

        return $paid;
    }

    /**
     * Stripe webhook events for this flow (delegated from the shared Stripe webhook endpoint when the object carries
     * metadata.crc_check_id). Same idempotent fulfilment as the success redirect.
     */
    public function handleStripeEvent(\Stripe\Event $event): void
    {
        $object = $event->data->object ?? null;
        $check = CriminalRecordCheck::find((int) ($object->metadata->crc_check_id ?? 0));
        if (!$check) {
            return;
        }

        try {
            if ($event->type === 'checkout.session.completed') {
                if ($this->syncStripeSession($check, $object->id)) {
                    $this->fulfil($check->fresh());
                }
            } elseif ($event->type === 'payment_intent.succeeded') {
                $check->update([
                    'status'                   => CriminalRecordCheck::STATUS_SUCCEEDED,
                    'stripe_payment_intent_id' => $object->id,
                    'paid_at'                  => $check->paid_at ?: now(),
                ]);
                $this->fulfil($check->fresh());
            } elseif ($event->type === 'payment_intent.payment_failed' && !$check->isPaid()) {
                $check->update([
                    'status'          => CriminalRecordCheck::STATUS_FAILED,
                    'failure_code'    => $object->last_payment_error->code ?? null,
                    'failure_message' => $object->last_payment_error->message ?? null,
                ]);
            }
        } catch (Throwable $e) {
            Log::error('CRC: Stripe webhook handling failed', ['check_id' => $check->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Runs exactly once per paid check: the fulfilled_at claim is an atomic conditional UPDATE, so the success
     * redirect, the webhook and the sync can all call this and only the first one does the work.
     * Credibled failures never lose the payment: the row keeps status=succeeded with credibled_error set, and the
     * admin email says so.
     */
    public function fulfil(CriminalRecordCheck $check): bool
    {
        if (!$check->isPaid()) {
            return false;
        }

        $claimed = CriminalRecordCheck::whereKey($check->id)
            ->where('status', CriminalRecordCheck::STATUS_SUCCEEDED)
            ->whereNull('fulfilled_at')
            ->update(['fulfilled_at' => now()]);

        if (!$claimed) {
            return false;
        }

        $check->refresh();
        $check->loadMissing(['application.property.user', 'application.tenant']);

        $this->submitToCredibled($check);
        $this->sendEmails($check);

        return true;
    }

    /** Create the Credibled check for the tenant (email read server-side from the tenant's account). */
    public function submitToCredibled(CriminalRecordCheck $check): void
    {
        $email = $check->application?->tenant?->email ?: $check->tenant?->email;
        $typeUuid = $check->credibled_check_type_uuid ?: CriminalRecordCheck::checkTypeUuid($check->level);

        if (!$email || !$typeUuid) {
            $check->update(['credibled_error' => !$email ? 'Tenant email not found on the application.' : 'Credibled check type is not configured.']);
            Log::error('CRC: cannot submit to Credibled', ['check_id' => $check->id, 'error' => $check->credibled_error]);

            return;
        }

        try {
            // force_create: every paid request is its own check -- never reuse another landlord's check for the same tenant
            $data = $this->credibled->createCheck($email, [$typeUuid], ['force_create' => true]);
        } catch (CredibledDuplicateException $e) {
            $existing = $e->existingUuid();
            if ($existing) {
                try {
                    $data = $this->credibled->status($existing) + ['uuid' => $existing];
                } catch (CredibledException $inner) {
                    $data = ['uuid' => $existing];
                }
            } else {
                $check->update(['credibled_error' => $e->getMessage()]);

                return;
            }
        } catch (CredibledException $e) {
            $check->update(['credibled_error' => $e->getMessage()]);

            return;
        } catch (Throwable $e) {
            Log::error('CRC: unexpected Credibled error', ['check_id' => $check->id, 'error' => $e->getMessage()]);
            $check->update(['credibled_error' => 'Unexpected error: ' . $e->getMessage()]);

            return;
        }

        $uuid = $data['uuid'] ?? null;
        if (!is_string($uuid) || $uuid === '') {
            $check->update(['credibled_error' => 'Credibled response had no check uuid.', 'credibled_response' => $data]);

            return;
        }

        $check->update([
            'credibled_check_uuid'      => $uuid,
            'credibled_application_url' => $data['cred_application_url'] ?? $data['application_url'] ?? null,
            'credibled_status'          => $data['application_status'] ?? 'Waiting On Candidate',
            'credibled_response'        => $data,
            'credibled_error'           => null,
            'submitted_at'              => now(),
            'status_checked_at'         => now(),
        ]);
    }

    /** Re-try the Credibled request for a paid check that failed to submit (admin action). */
    public function retrySubmission(CriminalRecordCheck $check): bool
    {
        if (!$check->isPaid() || $check->credibled_check_uuid) {
            return false;
        }
        $check->loadMissing(['application.tenant']);
        $this->submitToCredibled($check);
        $check->refresh();

        if ($check->credibled_check_uuid) {
            $this->sendTenantEmail($check);

            return true;
        }

        return false;
    }

    /** GET status/ from Credibled and store it. Returns false when there is nothing to refresh or the call failed. */
    public function refreshStatus(CriminalRecordCheck $check): bool
    {
        if (!$check->credibled_check_uuid) {
            return false;
        }

        try {
            $data = $this->credibled->status($check->credibled_check_uuid);
        } catch (CredibledException $e) {
            $check->update(['status_checked_at' => now()]);

            return false;
        }

        $this->applyStatus($check, $data);

        return true;
    }

    /**
     * Store application_status + result from a status response or a webhook payload. The overall result is taken
     * from a top-level "result"/"score", else from the check-type / scan rows (Review wins over Cleared).
     */
    public function applyStatus(CriminalRecordCheck $check, array $data): void
    {
        $status = $data['application_status'] ?? null;
        $result = self::extractResult($data);

        $update = ['status_checked_at' => now(), 'credibled_response' => $data];
        if (is_string($status) && $status !== '') {
            $update['credibled_status'] = $status;
            if ($status === CriminalRecordCheck::CREDIBLED_COMPLETE && !$check->completed_at) {
                $update['completed_at'] = now();
            }
        }
        if ($result !== null) {
            $update['credibled_result'] = $result;
        }
        // a fresh link if Credibled sent one
        $link = $data['cred_application_url'] ?? $data['application_url'] ?? null;
        if (is_string($link) && $link !== '') {
            $update['credibled_application_url'] = $link;
        }

        $check->update($update);
    }

    public static function extractResult(array $data): ?string
    {
        // Verified sandbox shape: top-level "score" plus per-type rows in check_types[] (create) /
        // check_statuses[] (status) / scan_list[] (webhook), each with "score" or "result".
        $values = [];
        foreach (['result', 'score', 'overall_result'] as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $values[] = $data[$key];
            }
        }
        foreach (['check_types', 'check_statuses', 'scan_list', 'checks'] as $listKey) {
            foreach ((array) ($data[$listKey] ?? []) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                foreach (['result', 'score'] as $key) {
                    if (isset($row[$key]) && is_string($row[$key]) && $row[$key] !== '') {
                        $values[] = $row[$key];
                    }
                }
            }
        }

        // Review wins over Cleared; None only when nothing better is known
        foreach (['Review', 'Cleared', 'None'] as $result) {
            if (in_array($result, $values, true)) {
                return $result;
            }
        }

        return null;
    }

    /**
     * Apply a stored Credibled webhook delivery to its check (matched by check uuid) and mark the event processed.
     * An event whose uuid matches no check stays unprocessed: it can arrive a moment before our own row has saved the
     * uuid, and the scheduled sync applies it then (it only looks back 7 days, so reference-check events age out).
     * Returns true when the event was applied.
     */
    public function processWebhookEvent(CredibledWebhookEvent $event): bool
    {
        $data = $event->payloadData();
        if ($data === null || !$event->check_uuid) {
            return false;
        }

        $check = CriminalRecordCheck::where('credibled_check_uuid', $event->check_uuid)->first();
        if (!$check) {
            return false;
        }

        $this->applyStatus($check, $data);
        $event->forceFill(['processed_at' => now()])->save();

        return true;
    }

    // ---------------------------------------------------------------- emails

    public static function adminEmails(): array
    {
        // admin/settings first -- env() is empty once config is cached (same as the income-verification flow)
        return array_values(array_filter(array_map('trim', explode(',', (string) (Settings::get('ADMIN_EMAILS') ?: env('ADMIN_EMAILS', ''))))));
    }

    public function sendEmails(CriminalRecordCheck $check): void
    {
        $check->loadMissing(['application.property.user', 'application.tenant']);
        $landlord = $check->application?->property?->user ?? $check->landlord;

        // 1) landlord invoice
        if ($check->invoiced_at === null && !empty($landlord?->email)) {
            try {
                Mail::to($landlord->email)->sendNow(new CriminalRecordCheckInvoiceMail($check));
                $check->forceFill(['invoiced_at' => now()])->save();
            } catch (Throwable $e) {
                Log::error('CRC: landlord invoice email failed', ['check_id' => $check->id, 'error' => $e->getMessage()]);
            }
        }

        // 2) admin alert (always, incl. Credibled failures so the team can act)
        $admins = self::adminEmails();
        if ($admins) {
            try {
                Mail::to($admins)->sendNow(new CriminalRecordCheckAdminMail($check));
            } catch (Throwable $e) {
                Log::error('CRC: admin email failed', ['check_id' => $check->id, 'error' => $e->getMessage()]);
            }
        }

        // 3) tenant: only once Credibled has a link for them
        if ($check->credibled_check_uuid) {
            $this->sendTenantEmail($check);
        }
    }

    public function sendTenantEmail(CriminalRecordCheck $check): void
    {
        $tenant = $check->application?->tenant ?? $check->tenant;
        if (empty($tenant?->email)) {
            return;
        }

        try {
            Mail::to($tenant->email)->sendNow(new CriminalRecordCheckTenantMail($check));
        } catch (Throwable $e) {
            Log::error('CRC: tenant email failed', ['check_id' => $check->id, 'error' => $e->getMessage()]);
        }
    }

    /** Pre-tax price, tax and total (cents) for a level on a property's province -- same tax logic as the other flows. */
    public static function quote(string $level, ?string $propertyState): array
    {
        $base = CriminalRecordCheck::priceCents($level);
        $tax = CanadaTaxService::calculate($propertyState, round($base / 100, 2));
        $total = (int) round($tax['total'] * 100);

        return [
            'base_cents'  => $base,
            'tax_cents'   => max(0, $total - $base),
            'total_cents' => $total,
            'tax'         => $tax,
            'tax_parts'   => CanadaTaxService::labelParts($tax),
        ];
    }

    /**
     * add/update by tanmay das 12-12-26: the finished report as raw PDF bytes, fetched server-side so the Credibled
     * link/key never reach the browser. Shared by the landlord and admin download buttons. Returns null when the
     * check is not complete or Credibled gave back something that is not a PDF; throws CredibledException when
     * the API call itself fails.
     */
    public function reportPdf(CriminalRecordCheck $check): ?string
    {
        if (!$check->credibled_check_uuid || !$check->isComplete()) {
            return null;
        }

        $response = $this->credibled->pdf($check->credibled_check_uuid);
        $type = strtolower((string) $response->header('Content-Type'));
        $body = $response->body();

        // JSON answer holding a download link: fetch it server-side
        if (str_contains($type, 'json')) {
            $json = CredibledClient::unwrap($response->json());
            $url = $json['pdf_url'] ?? $json['url'] ?? $json['download_url'] ?? $json['file'] ?? null;
            if (!is_string($url) || !str_starts_with($url, 'https://')) {
                return null;
            }
            $file = Http::timeout(30)->get($url);
            if (!$file->successful()) {
                return null;
            }
            $body = $file->body();
        }

        return str_starts_with($body, '%PDF') ? $body : null;
    }

    /** add/update by tanmay das 12-12-26: download response for reportPdf() bytes. */
    public static function pdfDownload(string $body, string $filename)
    {
        return response($body, 200, [
            'Content-Type'           => 'application/pdf',
            'Content-Disposition'    => 'attachment; filename="' . $filename . '"',
            'Cache-Control'          => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

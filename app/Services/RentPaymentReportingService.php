<?php

namespace App\Services;

use App\Mail\RentPaymentReportAdminMail;
use App\Mail\RentPaymentReportInvoiceMail;
use App\Mail\RentPaymentReportUpdateMail;
use App\Mail\RentReportingConsentRequestMail;
use App\Mail\RentReportingConsentResponseMail;
use App\Models\RentPaymentRecord;
use App\Models\RentPaymentReport;
use App\Models\RentReportingEvent;
use App\Models\RentReportingConsent;
use App\Models\TenantApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Mail;
use Stripe\Stripe;
use Throwable;

/**
 * add/update by tanmay das 22-12-26: Rent Payment Reporting (FrontLobby) -- tenant consent, landlord reports, Stripe
 * payment (same pattern as CriminalRecordCheckService), emails and the admin update. All mails are sent synchronously
 * (sendNow) because the live server has no queue worker.
 */
class RentPaymentReportingService
{
    /**
     * Why rent reporting is not available yet for an application, or null when it is.
     * Gate: the agreement number has been generated and the final rent terms are on record.
     */
    public static function blockedReason(TenantApplication $application): ?string
    {
        if (empty($application->agreement_id)) {
            return 'Available after the agreement number is generated';
        }
        if (!$application->hasRentTerms()) {
            return 'Enter the final rent terms first';
        }

        return null;
    }

    /** Pre-tax fee, tax and total (cents) for a property's province -- same tax logic as the other flows. */
    public static function quote(?string $propertyState): array
    {
        $base = RentPaymentReport::feeCents();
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

    public static function adminEmails(): array
    {
        return CriminalRecordCheckService::adminEmails();
    }

    // ---------------------------------------------------------------- consent

    /**
     * Create (or re-send) the consent request for an application and email the tenant. A new token is issued on every
     * send so an older email link stops working. Returns the consent row.
     */
    // add/update by tanmay das 22-12-26: takes the request -- IP, user agent and browser time zone go on the row and
    // into the audit trail
    public function requestConsent(TenantApplication $application, int $landlordId, Request $request): RentReportingConsent
    {
        $tz = RentReportingEvent::requestTimezone($request, RentPaymentScheduleService::timezoneFor($application));
        $consent = RentReportingConsent::withTrashed()->firstOrNew(['application_id' => $application->id]);
        $isResend = $consent->exists;
        if ($consent->trashed()) {
            $consent->restore();
        }

        $consent->fill([
            'tenant_id'     => $application->tenant_id,
            'landlord_id'   => $landlordId,
            'property_id'   => $application->property_id,
            'agreement_id'  => $application->agreement_id,
            'token'         => RentReportingConsent::newToken(),
            'status'        => RentReportingConsent::STATUS_PENDING,
            'request_count' => (int) $consent->request_count + 1,
            'requested_at'  => now(),
            'requested_ip'  => $request->ip(),
            'requested_timezone' => $tz,
            'responded_at'  => null,
            'responded_ip'  => null,
            'responded_user_agent' => null,
            'responded_timezone' => null,
        ])->save();

        RentReportingEvent::log($isResend ? 'consent_resent' : 'consent_requested', [
            'application_id' => $application->id, 'consent_id' => $consent->id,
        ], RentReportingEvent::ACTOR_LANDLORD, $landlordId, $request, null, [], $tz);

        $tenant = $application->tenant;
        if (!empty($tenant?->email)) {
            try {
                Mail::to($tenant->email)->sendNow(new RentReportingConsentRequestMail($consent));
            } catch (Throwable $e) {
                Log::error('RPR: consent request email failed', ['consent_id' => $consent->id, 'error' => $e->getMessage()]);
            }
        }

        return $consent;
    }

    /** Tenant approves or declines; the landlord is emailed the answer. */
    // add/update by tanmay das 22-12-26: takes the request (IP, user agent, browser time zone) and logs the event
    public function respondConsent(RentReportingConsent $consent, bool $approve, Request $request): void
    {
        $consent->loadMissing('application.property');
        $tz = RentReportingEvent::requestTimezone($request, RentPaymentScheduleService::timezoneFor($consent->application));
        $consent->update([
            'status'               => $approve ? RentReportingConsent::STATUS_APPROVED : RentReportingConsent::STATUS_DECLINED,
            'responded_at'         => now(),
            'responded_ip'         => $request->ip(),
            'responded_user_agent' => mb_substr((string) $request->userAgent(), 0, 500) ?: null,
            'responded_timezone'   => $tz,
            'consent_text'         => RentReportingConsent::CONSENT_TEXT,
        ]);

        RentReportingEvent::log($approve ? 'consent_approved' : 'consent_declined', [
            'application_id' => $consent->application_id, 'consent_id' => $consent->id,
        ], RentReportingEvent::ACTOR_TENANT, (int) $consent->tenant_id, $request, null, [], $tz);

        $consent->loadMissing(['application.property.user', 'landlord']);
        $landlord = $consent->application?->property?->user ?? $consent->landlord;
        if (!empty($landlord?->email)) {
            try {
                Mail::to($landlord->email)->sendNow(new RentReportingConsentResponseMail($consent));
            } catch (Throwable $e) {
                Log::error('RPR: consent response email failed', ['consent_id' => $consent->id, 'error' => $e->getMessage()]);
            }
        }
    }

    // ---------------------------------------------------------------- reports

    /**
     * Save a landlord report (status payment_pending), record each month as "unpaid" (source landlord_report) and tell
     * the admins payment is pending. add/update by tanmay das 22-12-26: months must still be inside their reporting
     * window and not recorded yet -- re-checked here inside the transaction.
     */
    public function createReport(RentReportingConsent $consent, TenantApplication $application, array $months, ?string $note, Request $request): RentPaymentReport
    {
        $quote = self::quote($application->property?->property_state);
        $schedule = RentPaymentScheduleService::months($consent, $application);
        $rows = collect($schedule['rows'])->keyBy('key');
        $tz = RentReportingEvent::requestTimezone($request, $schedule['tz']);

        if (empty($months)) {
            throw ValidationException::withMessages(['unpaid_months' => 'Select at least one month the tenant did not pay.']);
        }
        foreach ($months as $ym) {
            if (($rows[$ym]['state'] ?? null) !== RentPaymentScheduleService::STATE_REPORTABLE) {
                throw ValidationException::withMessages(['unpaid_months' => self::monthLabelSafe($ym) . ' cannot be reported now (outside its reporting window or already recorded).']);
            }
        }

        $report = DB::transaction(function () use ($consent, $application, $months, $note, $request, $quote, $rows, $tz, $schedule) {
        $report = RentPaymentReport::create([
            'consent_id'           => $consent->id,
            'application_id'       => $application->id,
            'property_id'          => $application->property_id,
            'landlord_id'          => $consent->landlord_id,
            'tenant_id'            => $application->tenant_id,
            'agreement_id'         => $application->agreement_id,
            'monthly_rent_amount'  => $application->final_rent_amount,
            'rent_due_day'         => $application->rent_due_day,
            'unpaid_months'        => array_values($months),
            'note'                 => $note,
            'landlord_declared_at' => now(),
            'client_ip'            => $request->ip(),
            'client_timezone'      => $tz,
            'client_user_agent'    => mb_substr((string) $request->userAgent(), 0, 500) ?: null,
            'amount_cents'         => $quote['base_cents'],
            'tax_cents'            => $quote['tax_cents'],
            'charged_cents'        => $quote['total_cents'],
            'status'               => RentPaymentReport::STATUS_PENDING,
            'report_status'        => RentPaymentReport::REPORT_PAYMENT_PENDING,
        ]);

        $refs = ['application_id' => $application->id, 'consent_id' => $consent->id, 'report_id' => $report->id];
        RentReportingEvent::log('report_submitted', $refs, RentReportingEvent::ACTOR_LANDLORD, (int) $consent->landlord_id, $request, null, ['months' => array_values($months)], $tz);

        foreach ($months as $ym) {
            $row = $rows[$ym];
            try {
                $record = RentPaymentRecord::create([
                    'application_id'         => $application->id,
                    'consent_id'             => $consent->id,
                    'tenant_id'              => $application->tenant_id,
                    'landlord_id'            => $consent->landlord_id,
                    'property_id'            => $application->property_id,
                    'agreement_id'           => $application->agreement_id,
                    'period'                 => $row['period']->format('Y-m-d'),
                    'due_date'               => $row['due']->format('Y-m-d'),
                    'grace_ends_at'          => $row['grace_end']->copy()->setTimezone(config('app.timezone')),
                    'status'                 => RentPaymentRecord::STATUS_UNPAID,
                    'source'                 => RentPaymentRecord::SOURCE_LANDLORD,
                    'rent_payment_report_id' => $report->id,
                    'amount'                 => $application->final_rent_amount,
                    'recorded_at'            => now(),
                    'recorded_timezone'      => $schedule['tz'],
                    'recorded_by_type'       => RentReportingEvent::ACTOR_LANDLORD,
                    'recorded_by'            => $consent->landlord_id,
                    'recorded_ip'            => $request->ip(),
                    'notes'                  => $note,
                ]);
            } catch (\Illuminate\Database\QueryException $e) {
                throw ValidationException::withMessages(['unpaid_months' => self::monthLabelSafe($ym) . ' has already been recorded.']);
            }
            RentReportingEvent::log('month_reported_unpaid', $refs + ['record_id' => $record->id], RentReportingEvent::ACTOR_LANDLORD,
                (int) $consent->landlord_id, $request, null, ['period' => $ym], $tz);
        }

        return $report;
        });

        $this->sendAdminMail($report, RentPaymentReportAdminMail::KIND_SUBMITTED);

        return $report;
    }

    /**
     * Pull the Checkout Session from Stripe and record the payment on the report. Returns true when it is paid.
     * The session must carry this report's id in its metadata -- a session id from the query string is never trusted.
     */
    public function syncStripeSession(RentPaymentReport $report, ?string $sessionId = null): bool
    {
        $sessionId = $sessionId ?: $report->stripe_checkout_session_id;
        if (!$sessionId) {
            return $report->isPaid();
        }

        Stripe::setApiKey(config('stripe.secret'));
        /** @var \Stripe\Checkout\Session $session */
        $session = \Stripe\Checkout\Session::retrieve([
            'id'     => $sessionId,
            'expand' => ['payment_intent.latest_charge'],
        ]);

        if ((string) ($session->metadata->rpr_report_id ?? '') !== (string) $report->id) {
            Log::warning('RPR: Stripe session does not belong to this report', ['report_id' => $report->id, 'session' => $session->id]);

            return $report->isPaid();
        }

        $intent = $session->payment_intent;
        $charge = $intent->latest_charge ?? null;
        $paid = ($session->payment_status === 'paid') || (($intent->status ?? null) === 'succeeded');

        $update = [
            'stripe_checkout_session_id' => $session->id,
            'stripe_payment_intent_id'   => $intent->id ?? $report->stripe_payment_intent_id,
            'stripe_charge_id'           => $charge->id ?? $report->stripe_charge_id,
            'stripe_balance_txn_id'      => $charge->balance_transaction ?? $report->stripe_balance_txn_id,
            'payment_method_type'        => $intent->payment_method_types[0] ?? $report->payment_method_type,
            'receipt_url'                => $charge->receipt_url ?? $report->receipt_url,
        ];

        if ($paid) {
            $update['status'] = RentPaymentReport::STATUS_SUCCEEDED;
            $update['paid_at'] = $report->paid_at ?: now();
        } elseif ($session->status === 'expired') {
            $update['status'] = 'expired';
        }

        $report->update($update);

        return $paid;
    }

    /** Stripe webhook events carrying metadata.rpr_report_id (delegated from the shared Stripe webhook endpoint). */
    public function handleStripeEvent(\Stripe\Event $event): void
    {
        $object = $event->data->object ?? null;
        $report = RentPaymentReport::find((int) ($object->metadata->rpr_report_id ?? 0));
        if (!$report) {
            return;
        }

        try {
            if ($event->type === 'checkout.session.completed') {
                if ($this->syncStripeSession($report, $object->id)) {
                    $this->fulfil($report->fresh());
                }
            } elseif ($event->type === 'payment_intent.succeeded') {
                $report->update([
                    'status'                   => RentPaymentReport::STATUS_SUCCEEDED,
                    'stripe_payment_intent_id' => $object->id,
                    'paid_at'                  => $report->paid_at ?: now(),
                ]);
                $this->fulfil($report->fresh());
            } elseif ($event->type === 'payment_intent.payment_failed' && !$report->isPaid()) {
                $report->update([
                    'status'          => RentPaymentReport::STATUS_FAILED,
                    'failure_code'    => $object->last_payment_error->code ?? null,
                    'failure_message' => $object->last_payment_error->message ?? null,
                ]);
            }
        } catch (Throwable $e) {
            Log::error('RPR: Stripe webhook handling failed', ['report_id' => $report->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Runs exactly once per paid report (atomic fulfilled_at claim, same as the criminal record check): moves the report
     * to awaiting_admin with the 72-hour due time, emails the landlord the invoice and the admins the filing task.
     */
    // add/update by tanmay das 22-12-26: $request = the landlord's success redirect (IP/time zone logged); null from the
    // Stripe webhook (logged as system)
    public function fulfil(RentPaymentReport $report, ?Request $request = null): bool
    {
        if (!$report->isPaid()) {
            return false;
        }

        $claimed = RentPaymentReport::whereKey($report->id)
            ->where('status', RentPaymentReport::STATUS_SUCCEEDED)
            ->whereNull('fulfilled_at')
            ->update(['fulfilled_at' => now()]);

        if (!$claimed) {
            return false;
        }

        $report->refresh();
        $paidAt = $report->paid_at ?: now();
        $report->update([
            'report_status' => $report->report_status === RentPaymentReport::REPORT_PAYMENT_PENDING
                ? RentPaymentReport::REPORT_AWAITING_ADMIN
                : $report->report_status,
            'admin_due_at'  => $report->admin_due_at ?: $paidAt->copy()->addHours(RentPaymentReport::ADMIN_SLA_HOURS),
        ]);
        $report->loadMissing(['application.property.user', 'application.tenant']);

        RentReportingEvent::log('payment_succeeded', [
            'application_id' => $report->application_id, 'consent_id' => $report->consent_id, 'report_id' => $report->id,
        ], $request ? RentReportingEvent::ACTOR_LANDLORD : RentReportingEvent::ACTOR_SYSTEM, $request ? (int) $report->landlord_id : null,
            $request, $report->client_timezone ?: RentPaymentScheduleService::timezoneFor($report->application),
            ['invoice_no' => $report->invoice_no, 'charged_cents' => $report->charged_cents, 'via' => $request ? 'success_redirect' : 'stripe_webhook']);

        $landlord = $report->application?->property?->user ?? $report->landlord;
        if ($report->invoiced_at === null && !empty($landlord?->email)) {
            try {
                Mail::to($landlord->email)->sendNow(new RentPaymentReportInvoiceMail($report));
                $report->forceFill(['invoiced_at' => now()])->save();
            } catch (Throwable $e) {
                Log::error('RPR: landlord invoice email failed', ['report_id' => $report->id, 'error' => $e->getMessage()]);
            }
        }

        $this->sendAdminMail($report, RentPaymentReportAdminMail::KIND_PAID);

        return true;
    }

    /** Admin posts the FrontLobby outcome; the landlord is emailed the update. */
    public function adminUpdate(RentPaymentReport $report, string $status, string $message, int $adminId, ?Request $request = null): void
    {
        $report->update([
            'report_status'        => $status,
            'admin_update_message' => $message,
            'admin_updated_at'     => now(),
            'admin_updated_by'     => $adminId,
        ]);

        // add/update by tanmay das 22-12-26: audit trail
        RentReportingEvent::log('admin_updated', [
            'application_id' => $report->application_id, 'consent_id' => $report->consent_id, 'report_id' => $report->id,
        ], RentReportingEvent::ACTOR_ADMIN, $adminId, $request, config('app.timezone'), ['status' => $status]);

        $report->loadMissing(['application.property.user', 'landlord']);
        $landlord = $report->application?->property?->user ?? $report->landlord;
        if (!empty($landlord?->email)) {
            try {
                Mail::to($landlord->email)->sendNow(new RentPaymentReportUpdateMail($report));
            } catch (Throwable $e) {
                Log::error('RPR: landlord update email failed', ['report_id' => $report->id, 'error' => $e->getMessage()]);
            }
        }
    }

    private static function monthLabelSafe(string $ym): string
    {
        return RentPaymentReport::monthLabel($ym);
    }

    private function sendAdminMail(RentPaymentReport $report, string $kind): void
    {
        $admins = self::adminEmails();
        if (!$admins) {
            return;
        }

        try {
            Mail::to($admins)->sendNow(new RentPaymentReportAdminMail($report, $kind));
        } catch (Throwable $e) {
            Log::error('RPR: admin email failed', ['report_id' => $report->id, 'kind' => $kind, 'error' => $e->getMessage()]);
        }
    }
}

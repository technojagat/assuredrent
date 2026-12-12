<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\CriminalRecordCheck;
use App\Models\RequiredDocument;
use App\Models\TenantApplication;
use App\Services\Credibled\CredibledClient;
use App\Services\Credibled\CredibledException;
use App\Services\CriminalRecordCheckService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Stripe\Checkout\Session as CheckoutSession;
use Stripe\Stripe;
use Throwable;

/**
 * add/update by tanmay das 11-12-26: landlord side of the Canadian Criminal Record Check (Credibled):
 * level choice + consent -> Stripe Checkout -> success redirect (verifies the session server-side and runs the
 * one-time fulfilment) -> status page with refresh / PDF report. Mirrors IncomeVerificationPaymentController.
 */
class CriminalRecordCheckController extends Controller
{
    public function __construct(private CriminalRecordCheckService $service)
    {
    }

    /** Start a Stripe Checkout Session for the chosen level, then redirect to Stripe. */
    public function createCheckout(Request $request, TenantApplication $application)
    {
        $this->authorizeLandlord($application);
        $back = $this->applicantsUrl($application);

        $data = $request->validate([
            'level' => ['required', Rule::in(CriminalRecordCheck::LEVELS)],
        ]);
        $level = $data['level'];

        $existing = CriminalRecordCheck::where('application_id', $application->id)->paid()->latest('id')->get()
            ->first(fn ($c) => $c->blocksNewRequest());
        if ($existing) {
            return redirect($back)->with('error', 'A criminal record check has already been requested for application ' . ($application->application_id ?: $application->id) . '.');
        }

        // admin-managed consent: re-validated server-side (throws back to the page when an item is unchecked)
        if (RequiredDocument::needsAcknowledgment($application, RequiredDocument::CONTEXT_LANDLORD_CRIMINAL_RECORD_CHECK)) {
            $activeDocs = RequiredDocument::ensureAcknowledged($request, RequiredDocument::CONTEXT_LANDLORD_CRIMINAL_RECORD_CHECK);
            RequiredDocument::persistAcknowledgments($application, $activeDocs);
        }

        if (empty($application->tenant?->email)) {
            return redirect($back)->with('error', 'This tenant has no email address on file, so the check cannot be sent.');
        }

        $typeUuid = CriminalRecordCheck::checkTypeUuid($level);
        $quote = CriminalRecordCheckService::quote($level, $application->property?->property_state);
        if ($quote['base_cents'] <= 0 || !$typeUuid) {
            return redirect($back)->with('error', 'Criminal record checks are not available yet. Please try again later.');
        }

        $check = CriminalRecordCheck::create([
            'application_id'            => $application->id,
            'property_id'               => $application->property_id,
            'landlord_id'               => auth()->id(),
            'tenant_id'                 => $application->tenant_id,
            'level'                     => $level,
            'credibled_check_type_uuid' => $typeUuid,
            'amount_cents'              => $quote['base_cents'],
            'credibled_amount_cents'    => CriminalRecordCheck::credibledCostCents($level),
            'tax_cents'                 => $quote['tax_cents'],
            'charged_cents'             => $quote['total_cents'],
            'status'                    => CriminalRecordCheck::STATUS_PENDING,
            'client_ip'                 => $request->ip(),
        ]);

        $metadata = [
            'crc_check_id'   => (string) $check->id,
            'payment_kind'   => 'criminal_record_check',
            'level'          => $level,
            'application_id' => (string) ($application->application_id ?? $application->id),
            'landlord_id'    => (string) (auth()->user()->landlord_id ?? auth()->id()),
            'property_id'    => (string) ($application->property->property_identifier ?? $application->property_id),
            'tenant_id'      => (string) ($application->tenant?->tenant_id ?? ' '),
            'txn_no'         => $check->txn_no,
            'invoice_no'     => $check->invoice_no,
            'base_cents'     => (string) $quote['base_cents'],
            'tax_cents'      => (string) $quote['tax_cents'],
            'charged_cents'  => (string) $quote['total_cents'],
            'tax_province'   => (string) ($quote['tax']['province_code'] ?? ''),
            'tax_breakdown'  => $quote['tax_parts'] ? implode(' + ', $quote['tax_parts']) : 'none',
        ];

        // same line-item split as the other checkouts: fee, then tax as the difference so the lines add up exactly
        $lineItems = [[
            'quantity'   => 1,
            'price_data' => [
                'currency'     => config('stripe.currency'),
                'unit_amount'  => $quote['base_cents'],
                'product_data' => [
                    'name'        => CriminalRecordCheck::levelLabel($level) . " - Application #{$application->id}",
                    'description' => 'Tenant criminal record check through AssuredRent',
                ],
            ],
        ]];
        if ($quote['tax_cents'] > 0) {
            $lineItems[] = [
                'quantity'   => 1,
                'price_data' => [
                    'currency'     => config('stripe.currency'),
                    'unit_amount'  => $quote['tax_cents'],
                    'product_data' => [
                        'name'        => $quote['tax_parts'] ? implode(' + ', $quote['tax_parts']) : 'Tax',
                        'description' => 'Tax for ' . ($quote['tax']['province_name'] ?: $quote['tax']['province_code']),
                    ],
                ],
            ];
        }

        try {
            Stripe::setApiKey(config('stripe.secret'));
            $session = CheckoutSession::create([
                'mode'                => 'payment',
                'line_items'          => $lineItems,
                'success_url'         => route('landlord.applications.criminal.pay.success', [$application, 'check_id' => $check->id]) . '&session_id={CHECKOUT_SESSION_ID}',
                'cancel_url'          => route('landlord.applications.criminal.pay.cancel', [$application, 'check_id' => $check->id]),
                'metadata'            => $metadata,
                'payment_intent_data' => ['metadata' => $metadata],
                'customer_email'      => optional(auth()->user())->email,
                'expires_at'          => now()->addMinutes(30)->timestamp,
            ], [
                'idempotency_key' => 'crc-checkout-' . $check->txn_no,
            ]);
        } catch (Throwable $e) {
            Log::error('CRC: Stripe checkout could not be created', ['check_id' => $check->id, 'error' => $e->getMessage()]);
            $check->update(['status' => CriminalRecordCheck::STATUS_FAILED, 'failure_message' => 'Checkout could not be created: ' . $e->getMessage()]);

            return redirect($back)->with('error', 'The payment page could not be opened. Please try again in a moment.');
        }

        $check->update([
            'status'                     => CriminalRecordCheck::STATUS_CREATED,
            'stripe_checkout_session_id' => $session->id,
        ]);

        return redirect()->away($session->url, 303);
    }

    /** Stripe success return: verify the session server-side, then run the one-time fulfilment. */
    public function success(Request $request, TenantApplication $application)
    {
        $this->authorizeLandlord($application);
        $back = $this->applicantsUrl($application);

        $check = CriminalRecordCheck::where('id', $request->integer('check_id'))
            ->where('application_id', $application->id)
            ->where('landlord_id', auth()->id())
            ->first();

        if (!$check) {
            return redirect($back)->with('error', 'Payment reference not found. Please try again.');
        }

        $sessionId = (string) $request->query('session_id', '');
        if ($sessionId === '' || $sessionId === '{CHECKOUT_SESSION_ID}' || $sessionId !== $check->stripe_checkout_session_id) {
            $sessionId = (string) $check->stripe_checkout_session_id;
        }

        try {
            $paid = $check->isPaid() || $this->service->syncStripeSession($check, $sessionId);
        } catch (Throwable $e) {
            Log::warning('CRC: Stripe success verify failed', ['check_id' => $check->id, 'error' => $e->getMessage()]);
            $paid = false;
        }

        if (!$paid) {
            return redirect($back)->with('error', 'We could not confirm the payment yet. If you were charged, the check will be set up automatically shortly.');
        }

        $this->service->fulfil($check->fresh());
        $check->refresh();

        if ($check->isSubmissionFailed()) {
            return redirect($back)->with('success', 'Payment received. Our team will finish setting up the criminal record check and respond within 72 hours.');
        }

        return redirect($back)->with('success', 'Payment received. The tenant has been emailed a secure link to complete the criminal record check. The AssuredRent team will respond within 72 hours.');
    }

    public function cancel(Request $request, TenantApplication $application)
    {
        $this->authorizeLandlord($application);

        return redirect($this->applicantsUrl($application))->with('error', 'Payment canceled. No criminal record check was requested.');
    }

    /** Status / result page for the application's latest paid check. */
    public function show(TenantApplication $application)
    {
        $this->authorizeLandlord($application);
        $check = $this->latestPaidCheck($application);
        if (!$check) {
            return redirect($this->applicantsUrl($application))->with('error', 'No criminal record check has been requested for this application yet.');
        }

        // per check-type rows from the last Credibled response, without any personal data
        $rows = collect($check->credibled_response['check_statuses'] ?? $check->credibled_response['check_types'] ?? [])
            ->filter(fn ($r) => is_array($r))
            ->map(fn ($r) => [
                'name'   => $r['check_type_name'] ?? $r['name'] ?? 'Check',
                'status' => ucwords(strtolower(str_replace('_', ' ', (string) ($r['status'] ?? '')))),
                'result' => $r['score'] ?? $r['result'] ?? null,
            ])->values();

        return view('landlord.criminal_record_checks.show', [
            'application' => $application->loadMissing(['property', 'tenant']),
            'check'       => $check,
            'badge'       => CriminalRecordCheck::badgeFor($check),
            'rows'        => $rows,
            'backUrl'     => $this->applicantsUrl($application),
        ]);
    }

    /** "Refresh status" button: GET status/ from Credibled. */
    public function refresh(TenantApplication $application)
    {
        $this->authorizeLandlord($application);
        $check = $this->latestPaidCheck($application);
        if (!$check || !$check->credibled_check_uuid) {
            return back()->with('error', 'There is no status to refresh yet.');
        }

        return $this->service->refreshStatus($check)
            ? back()->with('success', 'Status updated.')
            : back()->with('error', 'The status could not be refreshed right now. Please try again later.');
    }

    /** Report PDF, proxied through our backend so the Credibled link/key never reach the browser. */
    public function pdf(TenantApplication $application, CredibledClient $client)
    {
        $this->authorizeLandlord($application);
        $check = $this->latestPaidCheck($application);
        abort_unless($check && $check->credibled_check_uuid && $check->isComplete(), 404);

        try {
            $response = $client->pdf($check->credibled_check_uuid);
            $type = strtolower((string) $response->header('Content-Type'));
            $body = $response->body();

            // JSON answer holding a download link: fetch it server-side
            if (str_contains($type, 'json')) {
                $json = CredibledClient::unwrap($response->json());
                $url = $json['pdf_url'] ?? $json['url'] ?? $json['download_url'] ?? $json['file'] ?? null;
                abort_unless(is_string($url) && str_starts_with($url, 'https://'), 404);
                $file = Http::timeout(30)->get($url);
                abort_unless($file->successful(), 502);
                $body = $file->body();
            }

            abort_unless(str_starts_with($body, '%PDF'), 502);
        } catch (CredibledException $e) {
            return back()->with('error', 'The report is not available yet. Please try again later.');
        }

        $name = 'criminal-record-check-' . ($application->application_id ?: $application->id) . '.pdf';

        return response($body, 200, [
            'Content-Type'           => 'application/pdf',
            'Content-Disposition'    => 'attachment; filename="' . $name . '"',
            'Cache-Control'          => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Invoice page -- reuses the income-verification invoice layout. */
    public function invoice(CriminalRecordCheck $check)
    {
        abort_unless((int) $check->landlord_id === (int) auth()->id() && $check->isPaid(), 403);

        $data = $check->invoiceData() + ['backUrl' => route('landlord.payments.index')];

        return view('landlord.financial_payment.invoice', ['payment' => $check, 'data' => $data]);
    }

    private function authorizeLandlord(TenantApplication $application): void
    {
        $application->loadMissing(['property', 'tenant']);
        abort_unless((int) $application->property?->user_id === (int) auth()->id(), 403);
    }

    private function latestPaidCheck(TenantApplication $application): ?CriminalRecordCheck
    {
        return CriminalRecordCheck::where('application_id', $application->id)
            ->where('landlord_id', auth()->id())
            ->paid()
            ->latest('id')
            ->first();
    }

    private function applicantsUrl(TenantApplication $application): string
    {
        return route('landlord.properties.applicants', $application->property_id);
    }
}

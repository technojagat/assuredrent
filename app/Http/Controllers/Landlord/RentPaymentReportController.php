<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\RentPaymentReport;
use App\Models\RentReportingConsent;
use App\Models\RentReportingEvent;
use App\Models\TenantApplication;
use App\Services\RentPaymentReportingService;
use App\Services\RentPaymentScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Stripe\Checkout\Session as CheckoutSession;
use Stripe\Stripe;
use Throwable;

/**
 * add/update by tanmay das 22-12-26: landlord side of Rent Payment Reporting (FrontLobby): tenant consent request/resend, report form (missed months + note + declaration), Stripe Checkout
 * (same pattern as CriminalRecordCheckController), status page and invoice. Every action is gated on the agreement
 * number (and rent terms) being on record.
 */
class RentPaymentReportController extends Controller
{
    public function __construct(private RentPaymentReportingService $service)
    {
    }

    /** Send (or re-send while pending) the consent request email to the tenant. */
    public function requestConsent(Request $request, TenantApplication $application)
    {
        $this->authorizeLandlord($application);
        $back = $this->applicantsUrl($application);

        if ($reason = RentPaymentReportingService::blockedReason($application)) {
            return redirect($back)->with('error', 'Rent Payment Reporting: ' . $reason . '.');
        }
        if (empty($application->tenant?->email)) {
            return redirect($back)->with('error', 'This tenant has no email address on file, so the consent request cannot be sent.');
        }

        $existing = RentReportingConsent::where('application_id', $application->id)->first();
        if ($existing?->isApproved()) {
            return redirect($back)->with('error', 'The tenant has already approved rent payment reporting.');
        }

        $this->service->requestConsent($application, (int) auth()->id(), $request); // add/update by tanmay das 22-12-26: request for IP/time zone

        return redirect($back)->with('success', ($existing ? 'Consent request re-sent' : 'Consent request sent') . ' to ' . ($application->tenant->name ?? 'the tenant') . '.');
    }

    /** Status page: consent, the report form (once approved) and every report with its payment / admin update. */
    public function show(TenantApplication $application)
    {
        $this->authorizeLandlord($application);

        $consent = RentReportingConsent::where('application_id', $application->id)->first();

        // add/update by tanmay das 22-12-26: record months whose grace period ended (does not rely on the scheduler
        // alone), then build the month schedule for the form and the history
        $schedule = ['tz' => RentPaymentScheduleService::timezoneFor($application), 'rows' => [], 'next' => null];
        if ($consent?->isApproved() && !RentPaymentReportingService::blockedReason($application)) {
            RentPaymentScheduleService::autoMarkPaid($consent, $application);
            $schedule = RentPaymentScheduleService::months($consent, $application);
        }

        $reports = RentPaymentReport::where('application_id', $application->id)
            ->where('landlord_id', auth()->id())
            ->latest('id')
            ->get();

        return view('landlord.rent_reporting.show', [
            'application'   => $application->loadMissing(['property', 'tenant']),
            'consent'       => $consent,
            'reports'       => $reports,
            'blockedReason' => RentPaymentReportingService::blockedReason($application),
            'quote'         => RentPaymentReportingService::quote($application->property?->property_state),
            'schedule'      => $schedule, // add/update by tanmay das 22-12-26: replaces the last-24-months grid
            'records'       => \App\Models\RentPaymentRecord::where('application_id', $application->id)->orderBy('period')->get(),
            'payReportId'   => (int) session('rpr_pay_report_id'),
            'backUrl'       => $this->applicantsUrl($application),
        ]);
    }

    /** Save a report (payment_pending) and email the admins; the page then offers the payment. */
    public function store(Request $request, TenantApplication $application)
    {
        $this->authorizeLandlord($application);
        $page = route('landlord.applications.rent-reporting.show', $application);

        if ($reason = RentPaymentReportingService::blockedReason($application)) {
            return redirect($page)->with('error', 'Rent Payment Reporting: ' . $reason . '.');
        }

        $consent = RentReportingConsent::where('application_id', $application->id)->first();
        if (!$consent?->isApproved()) {
            return redirect($page)->with('error', 'The tenant has not approved rent payment reporting.');
        }

        // add/update by tanmay das 22-12-26: grace periods that just ended are recorded first; only months inside their
        // reporting window (due date passed, grace period not ended, not recorded) are accepted
        RentPaymentScheduleService::autoMarkPaid($consent, $application);
        $reportable = RentPaymentScheduleService::reportableKeys($consent, $application);

        $data = $request->validate([
            'declaration'     => ['accepted'],
            'unpaid_months'   => ['required', 'array', 'min:1', 'max:24'],
            'unpaid_months.*' => ['required', 'string', 'distinct', Rule::in($reportable)],
            'note'            => ['nullable', 'string', 'max:2000'],
        ], [
            'declaration.accepted'   => 'Please confirm the declaration before submitting.',
            'unpaid_months.required' => 'Select at least one month the tenant did not pay.',
            'unpaid_months.*.in'     => 'One of the selected months can no longer be reported (its grace period has ended or it is already recorded).',
        ]);

        $months = collect($data['unpaid_months'])->sort()->values()->all();
        $report = $this->service->createReport($consent, $application, $months, $data['note'] ?? null, $request);

        return redirect($page)
            ->with('success', 'Report saved. Please complete the payment so our team can file it with FrontLobby.')
            ->with('rpr_pay_report_id', $report->id);
    }

    /** Start a Stripe Checkout Session for a saved, unpaid report. */
    public function createCheckout(Request $request, RentPaymentReport $report)
    {
        $application = $this->authorizeReport($report);
        $page = route('landlord.applications.rent-reporting.show', $application);

        if ($report->isPaid()) {
            return redirect($page)->with('error', 'This report has already been paid.');
        }
        if ($reason = RentPaymentReportingService::blockedReason($application)) {
            return redirect($page)->with('error', 'Rent Payment Reporting: ' . $reason . '.');
        }
        if (!$report->consent?->isApproved()) {
            return redirect($page)->with('error', 'The tenant has not approved rent payment reporting.');
        }

        // fee re-quoted at payment time (the admin may have changed it since the report was saved)
        $quote = RentPaymentReportingService::quote($application->property?->property_state);
        if ($quote['base_cents'] <= 0) {
            return redirect($page)->with('error', 'Rent payment reporting payments are not available yet. Please try again later.');
        }
        $report->update([
            'amount_cents'  => $quote['base_cents'],
            'tax_cents'     => $quote['tax_cents'],
            'charged_cents' => $quote['total_cents'],
        ]);

        $metadata = [
            'rpr_report_id'  => (string) $report->id,
            'payment_kind'   => 'rent_payment_report',
            'application_id' => (string) ($application->application_id ?? $application->id),
            'agreement_id'   => (string) $application->agreement_id,
            'landlord_id'    => (string) (auth()->user()->landlord_id ?? auth()->id()),
            'property_id'    => (string) ($application->property->property_identifier ?? $application->property_id),
            'tenant_id'      => (string) ($application->tenant?->tenant_id ?? ' '),
            'txn_no'         => $report->txn_no,
            'invoice_no'     => $report->invoice_no,
            'base_cents'     => (string) $quote['base_cents'],
            'tax_cents'      => (string) $quote['tax_cents'],
            'charged_cents'  => (string) $quote['total_cents'],
            'tax_province'   => (string) ($quote['tax']['province_code'] ?? ''),
            'tax_breakdown'  => $quote['tax_parts'] ? implode(' + ', $quote['tax_parts']) : 'none',
        ];

        $lineItems = [[
            'quantity'   => 1,
            'price_data' => [
                'currency'     => config('stripe.currency'),
                'unit_amount'  => $quote['base_cents'],
                'product_data' => [
                    'name'        => RentPaymentReport::ITEM_LABEL . ' - Agreement ' . $application->agreement_id,
                    'description' => 'Rent payment report filed through AssuredRent',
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
                'success_url'         => route('landlord.rent-reporting.pay.success', $report) . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url'          => route('landlord.rent-reporting.pay.cancel', $report),
                'metadata'            => $metadata,
                'payment_intent_data' => ['metadata' => $metadata],
                'customer_email'      => optional(auth()->user())->email,
                'expires_at'          => now()->addMinutes(30)->timestamp,
            ], [
                // one key per attempt: a report can be paid later after an abandoned checkout
                'idempotency_key' => 'rpr-checkout-' . $report->txn_no . '-' . now()->timestamp,
            ]);
        } catch (Throwable $e) {
            Log::error('RPR: Stripe checkout could not be created', ['report_id' => $report->id, 'error' => $e->getMessage()]);

            return redirect($page)->with('error', 'The payment page could not be opened. Please try again in a moment.');
        }

        $report->update([
            'status'                     => RentPaymentReport::STATUS_CREATED,
            'stripe_checkout_session_id' => $session->id,
        ]);

        // add/update by tanmay das 22-12-26: audit trail
        RentReportingEvent::log('checkout_started', [
            'application_id' => $application->id, 'consent_id' => $report->consent_id, 'report_id' => $report->id,
        ], RentReportingEvent::ACTOR_LANDLORD, (int) auth()->id(), $request, RentPaymentScheduleService::timezoneFor($application),
            ['charged_cents' => $quote['total_cents'], 'session' => $session->id]);

        return redirect()->away($session->url, 303);
    }

    /** Stripe success return: verify the session server-side, then run the one-time fulfilment. */
    public function success(Request $request, RentPaymentReport $report)
    {
        $application = $this->authorizeReport($report);
        $page = route('landlord.applications.rent-reporting.show', $application);

        $sessionId = (string) $request->query('session_id', '');
        if ($sessionId === '' || $sessionId === '{CHECKOUT_SESSION_ID}' || $sessionId !== $report->stripe_checkout_session_id) {
            $sessionId = (string) $report->stripe_checkout_session_id;
        }

        try {
            $paid = $report->isPaid() || $this->service->syncStripeSession($report, $sessionId);
        } catch (Throwable $e) {
            Log::warning('RPR: Stripe success verify failed', ['report_id' => $report->id, 'error' => $e->getMessage()]);
            $paid = false;
        }

        if (!$paid) {
            return redirect($page)->with('error', 'We could not confirm the payment yet. If you were charged, the report will be updated automatically shortly.');
        }

        $this->service->fulfil($report->fresh(), $request); // add/update by tanmay das 22-12-26: landlord IP/time zone logged

        return redirect($page)->with('success', 'Payment received. Your invoice has been emailed, and the AssuredRent team will update you within '
            . RentPaymentReport::ADMIN_SLA_HOURS . ' hours.');
    }

    public function cancel(RentPaymentReport $report)
    {
        $application = $this->authorizeReport($report);
        if (!$report->isPaid() && $report->status === RentPaymentReport::STATUS_CREATED) {
            $report->update(['status' => RentPaymentReport::STATUS_PENDING]);
        }

        return redirect()->route('landlord.applications.rent-reporting.show', $application)
            ->with('error', 'Payment canceled. Your report is saved; you can pay for it at any time from this page.');
    }

    /** Invoice page -- reuses the shared invoice layout. */
    public function invoice(RentPaymentReport $report)
    {
        abort_unless((int) $report->landlord_id === (int) auth()->id() && $report->isPaid(), 403);

        $data = $report->invoiceData() + ['backUrl' => route('landlord.payments.index')];

        return view('landlord.financial_payment.invoice', ['payment' => $report, 'data' => $data]);
    }

    private function authorizeLandlord(TenantApplication $application): void
    {
        $application->loadMissing(['property', 'tenant']);
        abort_unless((int) $application->property?->user_id === (int) auth()->id(), 403);
    }

    private function authorizeReport(RentPaymentReport $report): TenantApplication
    {
        abort_unless((int) $report->landlord_id === (int) auth()->id(), 403);
        $application = $report->application;
        abort_unless($application, 404);
        $this->authorizeLandlord($application);

        return $application;
    }

    private function applicantsUrl(TenantApplication $application): string
    {
        return route('landlord.properties.applicants', $application->property_id);
    }
}

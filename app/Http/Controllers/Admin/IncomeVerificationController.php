<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncomeVerification;
use App\Models\IncomeVerificationPayment;
use App\Models\TenantApplication;
use Illuminate\Http\Request;

// add/update by tanmay das 07-07-26
class IncomeVerificationController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('q');

        // add/update by tanmay das 19-10-26: tabs by income_verifications.status. "Pending" uses the same
        // set as the admin dashboard's "Income Verification - Pending" pill, so the pill's number matches.
        $tabs = [
            'pending'  => [IncomeVerification::STATUS_PENDING, IncomeVerification::STATUS_EMAIL_SENT, IncomeVerification::STATUS_IN_PROGRESS],
            'verified' => [IncomeVerification::STATUS_VERIFIED],
            'failed'   => [IncomeVerification::STATUS_FAILED],
            'expired'  => [IncomeVerification::STATUS_EXPIRED, IncomeVerification::STATUS_CANCELLED],
        ];
        $tab = array_key_exists($request->input('tab'), $tabs) ? $request->input('tab') : 'pending';

        // add/update by tanmay das 31-07-26: eager-load all payments (latest first) so the
        // index table's status badge and invoice icon can read income_verification_payments.status
        // directly, without an N+1 query per row.
        $base = fn () => IncomeVerification::query()
            ->when($search, function ($q) use ($search) {
                $q->where(function ($q2) use ($search) {
                    $q2->where('reference_id', 'like', "%{$search}%")
                        ->orWhere('request_guid', 'like', "%{$search}%")
                        ->orWhereHas('application', fn ($a) => $a->where('application_id', 'like', "%{$search}%"))
                        ->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('landlord', fn ($l) => $l->where('name', 'like', "%{$search}%"))
                        // add/update by tanmay das 07-07-26
                        ->orWhereHas('property', fn ($p) => $p->where('property_title', 'like', "%{$search}%"));
                });
            });

        // Counts follow the active search, so each badge says how many rows that tab would show.
        $counts = [];
        foreach ($tabs as $key => $statuses) {
            $counts[$key] = $base()->whereIn('status', $statuses)->count();
        }

        $verifications = $base()
            ->with([
                'application', 'tenant', 'landlord', 'property',
                'payments' => fn ($q) => $q->latest('id'),
            ])
            ->whereIn('status', $tabs[$tab])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.income_verifications.index', compact('verifications', 'tab', 'counts'));
    }

    public function show(IncomeVerification $incomeVerification)
    {
        $incomeVerification->loadMissing(['application', 'tenant', 'landlord', 'property', 'payments']);

        return view('admin.income_verifications.show', [
            'verification' => $incomeVerification,
        ]);
    }

    /**
     * Admin-only invoice view for the succeeded payment tied to an income
     * verification. Mirrors Landlord\IncomeVerificationPaymentController::invoice(),
     * but scoped by the verification itself (not the logged-in landlord) so it
     * works for any landlord's transaction from the admin session.
     */
    // add/update by tanmay das 31-07-26
    public function invoice(IncomeVerification $incomeVerification)
    {
        $payment = $incomeVerification->payments()
            ->where('status', IncomeVerificationPayment::STATUS_SUCCEEDED)
            ->latest('id')
            ->first();

        abort_unless($payment, 404, 'No paid invoice found for this income verification.');

        $amtCents  = (int) $payment->amount_cents;
        $amount    = round($amtCents / 100, 2);

        $application   = $payment->application()->with(['property.user', 'tenant'])->first();
        $landlordUser  = $application?->property?->user;
        $landlordName  = $landlordUser?->name ?? 'Landlord';
        $tenantName    = $application?->tenant?->name ?? 'Tenant';
        $appId         = $application?->id ?? $payment->application_id;
        $propertyIdent = $application?->property?->property_identifier ?? '-';

        // add/update by tanmay das 31-07-26: replaced the old flat config('billing.hst_rate')
        // calculation with a per-province GST/HST + PST/QST/RST lookup (canada_tax_rates),
        // keyed off the rental property's province (property_state) -- same as the
        // background-check invoice.
        $tax      = \App\Services\CanadaTaxService::calculate($application?->property?->property_state, $amount);
        $subtotal = $tax['subtotal'];
        $hst      = $tax['primary_amount'];
        $total    = $tax['total'];

        $brand   = config('app.name', 'AssuredRent');
        $subject = sprintf('%s Receipt: %s (App %s)', $brand, $payment->invoice_no, $appId);

        $data = [
            'heading'       => 'Payment Receipt / Invoice',
            'landlordName'  => $landlordName,
            'landlordEmail' => $landlordUser?->email,
            'propertyIdent' => $propertyIdent,
            'invoiceDate'   => optional($payment->paid_at)->format('Y-m-d') ?? now()->format('Y-m-d'),
            'invoiceNo'     => $payment->invoice_no,
            'orderId'       => $payment->txn_no,
            'tenantName'    => $tenantName,
            'qty'           => 1,
            'price'         => number_format($subtotal, 2),
            'subtotal'      => number_format($subtotal, 2),
            // add/update by tanmay das 31-07-26: dynamic GST/HST label + rate (was hardcoded "HST")
            'taxLabel'      => $tax['primary_label'],
            'taxRatePct'    => round($tax['primary_rate'] * 100, 2),
            'hstRatePct'    => round($tax['primary_rate'] * 100, 2),
            'hst'           => number_format($hst, 2),
            // add/update by tanmay das 31-07-26: PST/QST/RST row (only rendered when the province levies one)
            'pstLabel'      => $tax['pst_label'],
            'pstRatePct'    => round($tax['pst_rate'] * 100, 2),
            'pstAmount'     => number_format($tax['pst_amount'], 2),
            'total'         => number_format($total, 2),
            'issuerLine'    => config('billing.issuer_line'),
            'paidWith'      => ucfirst($payment->payment_method_type ?: 'card').' $'.number_format($total, 2).' (CAD)',
            'receiptUrl'    => $payment->receipt_url,
            'subject'       => $subject,
            'status'        => $payment->status,
        ];

        return view('admin.income_verifications.invoice', [
            'payment'      => $payment,
            'verification' => $incomeVerification,
            'data'         => $data,
        ]);
    }

    /**
     * Admin-only view of the tenant financial (bank statement) report page.
     * Renders the same view as Landlord\IncomeVerificationController::searchForm(),
     * but scoped by the application's actual landlord rather than the logged-in user,
     * so it works correctly for an admin session. Does not touch the landlord
     * controller/route at all.
     */
    // add/update by tanmay das 07-07-26
    public function financialCheck(TenantApplication $application)
    {
        $application->loadMissing('property');
        $landlordId = optional($application->property)->user_id;

        $verifications = IncomeVerification::where('application_id', $application->id)
            ->with(['application', 'tenant', 'property'])
            ->latest('id')
            ->get();

        // The payment is informational on this screen; it may not exist at all.
        $paymentForReport = IncomeVerificationPayment::where('application_id', $application->id)
            ->latest('id')
            ->first();

        $parsedData = [];
        foreach ($verifications as $verification) {
            $webhookPayload = $verification->webhook_payload;

            if (is_array($webhookPayload) && ! empty($webhookPayload['accounts'])) {
                $parsedData[] = [
                    'payment' => $paymentForReport,
                    'verification' => $verification,
                    'webhook_data' => $webhookPayload,
                    'account' => $webhookPayload['accounts'][0],
                ];
            }
        }

        $hasPaid = IncomeVerificationPayment::where([
            'application_id' => $application->id,
            'landlord_id' => $landlordId,
            // 'status' => 'succeeded',
        ])->exists();

        $latestPayment = IncomeVerificationPayment::where([
            'application_id' => $application->id,
            'landlord_id' => $landlordId,
        ])->latest()->first();

        return view('landlord.financial_check.index', [
            'application' => $application,
            'hasPaid' => $hasPaid,
            'latestPayment' => $latestPayment,
            'activeTab' => request()->input('tab', 'search'),
            'parsedFinancialData' => $parsedData,
            'isAdminView' => true,
        ]);
    }
}

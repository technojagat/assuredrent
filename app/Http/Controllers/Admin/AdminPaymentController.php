<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackgroundCheckPayment;
use App\Models\IncomeVerificationPayment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPaymentController extends Controller
{
    public function index(Request $request)
    {
        // Filters
        $request->validate([
            'from_date'      => ['nullable','date'],
            'to_date'        => ['nullable','date'],
            'landlord_id'    => ['nullable','integer'],
            'year'           => ['nullable','integer'],
            'status'         => ['nullable','in:succeeded,failed,pending,created,processing'],
            'invoice_search' => ['nullable','string','max:100'], // NEW
            // add/update by tanmay das 19-10-26: 'type' (now the tabs) is no longer validated -- an unknown
            // value falls back to the All tab below instead of redirecting back with an error
        ]);

        $from     = $request->input('from_date');
        $to       = $request->input('to_date');
        $landlord = $request->integer('landlord_id');
        $year     = $request->integer('year');
        $status   = $request->input('status');
        $invQ     = trim((string) $request->input('invoice_search', '')); // NEW
        $type     = in_array($request->input('type'), ['background_check', 'income_verification', 'criminal_record_check'], true) ? $request->input('type') : null;

        // add/update by tanmay das 31-07-26: builds a normalized query over either the
        // background-check or income-verification payment table, filtered identically,
        // so the two can be combined into one paginated "All Transactions" list below.
        // $ivIdExpr differs per table: background_check_payments has no income_verification_id
        // column, so it's selected as NULL there — the invoice icon needs it for the IV side.
        // add/update by tanmay das 01-08-26: joined through to the property so the Amount
        // column can be recomputed via CanadaTaxService and match what the invoice page
        // actually shows as "Total" -- amount_cents is the pre-tax base Stripe charged,
        // the invoice adds GST/HST (+PST/QST/RST where applicable) on top of it.
        $buildQuery = function (string $table, string $typeLabel, string $ivIdExpr) use ($status, $landlord, $year, $from, $to, $invQ) {
            return DB::table("{$table} as p")
                ->leftJoin('tenant_applications as ta', 'ta.id', '=', 'p.application_id')
                ->leftJoin('properties as prop', 'prop.id', '=', 'ta.property_id')
                ->whereNull('p.deleted_at')
                ->selectRaw(
                    'p.id, ? as payment_type, p.invoice_no, p.txn_no, p.amount_cents, p.currency, '.
                    'p.status, p.client_ip, p.landlord_id, COALESCE(p.paid_at, p.created_at) as txn_date, '.
                    // add/update by tanmay das 29-08-26: the properties join was already here for
                    // property_state (tax); the Property column just reads three more of its columns,
                    // so it costs no extra query. Left join -- a payment whose application or property
                    // row is gone still lists, with the column showing a dash.
                    'prop.id as property_id, prop.property_title, prop.property_identifier, '.
                    'prop.property_state, '.
                    $ivIdExpr.' as income_verification_id',
                    [$typeLabel]
                )
                ->when($status, fn ($qq) => $qq->where('p.status', $status))
                ->when($landlord, fn ($qq) => $qq->where('p.landlord_id', $landlord))
                ->when($year, function ($qq) use ($year) {
                    $qq->where(function ($x) use ($year) {
                        $x->whereYear('p.paid_at', $year)
                          ->orWhere(function ($y) use ($year) {
                              $y->whereNull('p.paid_at')->whereYear('p.created_at', $year);
                          });
                    });
                })
                ->when($from, function ($qq) use ($from) {
                    $qq->where(function ($x) use ($from) {
                        $x->whereDate('p.paid_at', '>=', $from)
                          ->orWhere(function ($y) use ($from) {
                              $y->whereNull('p.paid_at')->whereDate('p.created_at', '>=', $from);
                          });
                    });
                })
                ->when($to, function ($qq) use ($to) {
                    $qq->where(function ($x) use ($to) {
                        $x->whereDate('p.paid_at', '<=', $to)
                          ->orWhere(function ($y) use ($to) {
                              $y->whereNull('p.paid_at')->whereDate('p.created_at', '<=', $to);
                          });
                    });
                })
                ->when($invQ !== '', function ($qq) use ($invQ) { // NEW
                    $qq->where(function ($x) use ($invQ) {
                        $x->where('p.invoice_no', 'like', '%'.$invQ.'%')
                          ->orWhere('p.txn_no', 'like', '%'.$invQ.'%');
                    });
                });
        };

        $bc = $buildQuery('background_check_payments', 'background_check', 'NULL');
        $iv = $buildQuery('income_verification_payments', 'income_verification', 'p.income_verification_id');

        // add/update by tanmay das 11-12-26: criminal record checks (same payment column names)
        $crc = $buildQuery('criminal_record_checks', 'criminal_record_check', 'NULL');

        $union = match ($type) {
            'background_check'      => $bc,
            'income_verification'   => $iv,
            'criminal_record_check' => $crc,
            default                 => $bc->unionAll($iv)->unionAll($crc),
        };

        // add/update by tanmay das 19-10-26: per-tab counts for the type tabs, honouring every other filter.
        // Counted through fromSub() because the select carries a binding (the type label).
        $bcCount = DB::query()->fromSub($buildQuery('background_check_payments', 'background_check', 'NULL'), 'x')->count();
        $ivCount = DB::query()->fromSub($buildQuery('income_verification_payments', 'income_verification', 'p.income_verification_id'), 'x')->count();
        $crcCount = DB::query()->fromSub($buildQuery('criminal_record_checks', 'criminal_record_check', 'NULL'), 'x')->count(); // add/update by tanmay das 11-12-26
        $typeCounts = [
            'all'                   => $bcCount + $ivCount + $crcCount,
            'background_check'      => $bcCount,
            'income_verification'   => $ivCount,
            'criminal_record_check' => $crcCount,
        ];

        $payments = $union->orderByDesc('txn_date')->orderByDesc('id')->paginate(25)->appends($request->query());

        // Batch-load landlords for the rows on this page (avoids an N+1 query per row).
        $landlordIds = $payments->getCollection()->pluck('landlord_id')->filter()->unique();
        $landlordsById = User::whereIn('id', $landlordIds)->get(['id', 'name', 'email', 'landlord_id'])->keyBy('id');
        $payments->getCollection()->transform(function ($row) use ($landlordsById) {
            $row->landlord = $landlordsById->get($row->landlord_id);

            // add/update by tanmay das 01-08-26: recompute the same way the invoice page does
            // (CanadaTaxService::calculate), so the two never disagree.
            $tax = \App\Services\CanadaTaxService::calculate($row->property_state, round($row->amount_cents / 100, 2));
            $row->invoice_total = $tax['total'];

            return $row;
        });

        $landlords = User::where('role', 'landlord')->orderBy('name')->get(['id','name','email','landlord_id']);

        $years = DB::table('background_check_payments')->whereNull('deleted_at')
            ->selectRaw('YEAR(COALESCE(paid_at, created_at)) as y')->pluck('y')
            ->merge(
                DB::table('income_verification_payments')->whereNull('deleted_at')
                    ->selectRaw('YEAR(COALESCE(paid_at, created_at)) as y')->pluck('y')
            )
            // add/update by tanmay das 11-12-26
            ->merge(
                DB::table('criminal_record_checks')->whereNull('deleted_at')
                    ->selectRaw('YEAR(COALESCE(paid_at, created_at)) as y')->pluck('y')
            )
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        return view('admin.payments.index', [
            'payments'  => $payments,
            'landlords' => $landlords,
            'years'     => $years,
            'typeCounts' => $typeCounts, // add/update by tanmay das 19-10-26
            'filters'   => ['type' => $type] + $request->only(['from_date','to_date','landlord_id','year','status','invoice_search']),
        ]);
    }

    public function show(BackgroundCheckPayment $payment)
    {
        // Eager load context for display
        $payment->loadMissing(['application.property.user','application.tenant']);

        return view('admin.payments.show', [
            'payment'     => $payment,
            'application' => $payment->application,
            'landlord'    => optional(optional($payment->application)->property)->user,
            'tenant'      => optional($payment->application)->tenant,
        ]);
    }

    /**
     * Admin-only transaction detail page for an income-verification payment —
     * mirrors show() above, kept separate since it's a different model/table.
     */
    // add/update by tanmay das 31-07-26
    public function showIncomeVerification(IncomeVerificationPayment $payment)
    {
        $payment->loadMissing(['application.property.user','application.tenant','incomeVerification']);

        return view('admin.payments.show_income_verification', [
            'payment'     => $payment,
            'application' => $payment->application,
            'landlord'    => optional(optional($payment->application)->property)->user,
            'tenant'      => optional($payment->application)->tenant,
        ]);
    }

    public function invoice(BackgroundCheckPayment $payment)
    {
        $amtCents  = (int) $payment->amount_cents;
        $amount    = round($amtCents / 100, 2);

        // add/update by tanmay das 28-07-26: load property before computing tax,
        // its province drives the canada_tax_rates lookup below.
        $application   = $payment->application()->with(['property.user','tenant'])->first();
        $landlordUser  = $application?->property?->user;
        $landlordName  = $landlordUser?->name ?? 'Landlord';
        $appId         = $application?->id ?? $payment->application_id;
        $tenantName    = $application?->tenant?->name ?? 'Tenant';
        $propertyIdent = $application?->property?->property_identifier ?? '-';

        // add/update by tanmay das 28-07-26: replaced the old flat config('billing.hst_rate')
        // calculation with a per-province GST/HST + PST/QST/RST lookup (canada_tax_rates),
        // keyed off the rental property's province (property_state).
        $tax      = \App\Services\CanadaTaxService::calculate($application?->property?->property_state, $amount);
        $subtotal = $tax['subtotal'];
        $hst      = $tax['primary_amount'];
        $total    = $tax['total'];

        $brand   = config('app.name', 'AssuredRent');
        $subject = sprintf('%s Receipt: %s (App %s)', $brand, $payment->invoice_no, $appId);

        $data = [
            'heading'      => 'Payment Receipt / Invoice',
            'landlordName' => $landlordName,
            'invoiceDate'  => optional($payment->paid_at)->format('Y-m-d') ?? now()->format('Y-m-d'),
            'invoiceNo'    => $payment->invoice_no,
            'orderId'      => $payment->txn_no,
            'tenantName'   => $tenantName,
            'qty'          => 1,
            'price'        => number_format($subtotal, 2),
            'subtotal'     => number_format($subtotal, 2),
            // add/update by tanmay das 28-07-26: dynamic GST/HST label + rate (was hardcoded "HST (13%)")
            'taxLabel'     => $tax['primary_label'],
            'taxRatePct'   => round($tax['primary_rate'] * 100, 2),
            'hstRatePct'   => round($tax['primary_rate'] * 100, 2),
            'hst'          => number_format($hst, 2),
            // add/update by tanmay das 28-07-26: PST/QST/RST row (only rendered when the province levies one)
            'pstLabel'     => $tax['pst_label'],
            'pstRatePct'   => round($tax['pst_rate'] * 100, 2),
            'pstAmount'    => number_format($tax['pst_amount'], 2),
            'total'        => number_format($total, 2),
            'issuerLine'   => config('billing.issuer_line'),
            'paidWith'     => ucfirst($payment->payment_method_type ?: 'card').' $'.number_format($total,2).' (CAD)',
            'receiptUrl'   => $payment->receipt_url,
            'subject'      => $subject,
            'landlordEmail'=> $landlordUser?->email,
            'propertyIdent'=> $propertyIdent,
            'status'       => $payment->status,
        ];

        return view('admin.payments.invoice', [
            'payment'     => $payment,
            'data'        => $data,
            'application' => $application,
        ]);
    }
}

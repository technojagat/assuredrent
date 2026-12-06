<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackgroundCheckPayment;
use App\Models\User;
use Illuminate\Http\Request;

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
        ]);

        $from     = $request->input('from_date');
        $to       = $request->input('to_date');
        $landlord = $request->integer('landlord_id');
        $year     = $request->integer('year');
        $status   = $request->input('status');
        $invQ     = trim((string) $request->input('invoice_search', '')); // NEW

        $q = BackgroundCheckPayment::query()
            ->with(['application.property.user','application.tenant'])
            ->when($status, fn($qq) => $qq->where('status', $status))
            ->when($landlord, fn($qq) => $qq->where('landlord_id', $landlord))
            ->when($year, function ($qq) use ($year) {
                $qq->where(function ($x) use ($year) {
                    $x->whereYear('paid_at', $year)
                      ->orWhere(function ($y) use ($year) {
                          $y->whereNull('paid_at')->whereYear('created_at', $year);
                      });
                });
            })
            ->when($from, function ($qq) use ($from) {
                $qq->where(function ($x) use ($from) {
                    $x->whereDate('paid_at', '>=', $from)
                      ->orWhere(function ($y) use ($from) {
                          $y->whereNull('paid_at')->whereDate('created_at', '>=', $from);
                      });
                });
            })
            ->when($to, function ($qq) use ($to) {
                $qq->where(function ($x) use ($to) {
                    $x->whereDate('paid_at', '<=', $to)
                      ->orWhere(function ($y) use ($to) {
                          $y->whereNull('paid_at')->whereDate('created_at', '<=', $to);
                      });
                });
            })
            ->when($invQ !== '', function ($qq) use ($invQ) { // NEW
                $qq->where(function ($x) use ($invQ) {
                    $x->where('invoice_no', 'like', '%'.$invQ.'%')
                      ->orWhere('txn_no', 'like', '%'.$invQ.'%');
                });
            })
            ->latest('id');

        $payments = $q->paginate(25)->appends($request->query());

        $landlords = User::where('role', 'landlord')->orderBy('name')->get(['id','name','email','landlord_id']);

        $years = BackgroundCheckPayment::selectRaw('DISTINCT YEAR(COALESCE(paid_at, created_at)) as y')
            ->orderBy('y','desc')
            ->pluck('y')
            ->filter()
            ->values();

        return view('admin.payments.index', [
            'payments'  => $payments,
            'landlords' => $landlords,
            'years'     => $years,
            'filters'   => $request->only(['from_date','to_date','landlord_id','year','status','invoice_search']),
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

    public function invoice(BackgroundCheckPayment $payment)
    {
        // ... keep your existing invoice() from earlier answer ...
        // (no changes required)
        $amtCents  = (int) $payment->amount_cents;
        $amount    = round($amtCents / 100, 2);
        $hstRate   = (float) config('billing.hst_rate', 0.13);
        $inclusive = (bool) config('billing.tax_inclusive', true);

        if ($inclusive) {
            $subtotal = round($amount / (1 + $hstRate), 2);
            $hst      = round($amount - $subtotal, 2);
            $total    = $amount;
        } else {
            $subtotal = $amount;
            $hst      = round($subtotal * $hstRate, 2);
            $total    = round($subtotal + $hst, 2);
        }

        $application   = $payment->application()->with(['property.user','tenant'])->first();
        $landlordUser  = $application?->property?->user;
        $landlordName  = $landlordUser?->name ?? 'Landlord';
        $appId         = $application?->id ?? $payment->application_id;
        $tenantName    = $application?->tenant?->name ?? 'Tenant';
        $propertyIdent = $application?->property?->property_identifier ?? '-';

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
            'hstRatePct'   => (int) round($hstRate * 100),
            'hst'          => number_format($hst, 2),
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

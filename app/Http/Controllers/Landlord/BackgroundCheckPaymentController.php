<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\BackgroundCheckPayment;
use App\Models\RequiredDocument;
use App\Models\TenantApplication;
use App\Models\TenantProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\BackgroundCheckInvoiceMail;
use Stripe\Stripe;
use Stripe\Checkout\Session as CheckoutSession;

class BackgroundCheckPaymentController extends Controller
{

    // add/update by tanmay das 31-07-26: "My Transactions" now merges both payment types
    // (background-check + income-verification) for the logged-in landlord into one paginated,
    // searchable list -- same UNION approach used for the admin All Transactions page
    // (Admin\AdminPaymentController::index()).
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $landlordId = auth()->id();

        // add/update by tanmay das 31-07-26: joined through to the property so the Amount
        // column can be recomputed via CanadaTaxService and match what the invoice page
        // actually shows as "Total" -- amount_cents is the pre-tax base Stripe charged,
        // the invoice adds GST/HST (+PST/QST/RST where applicable) on top of it.
        $buildQuery = function (string $table, string $typeLabel, string $ivIdExpr) use ($search, $landlordId) {
            return DB::table("{$table} as p")
                ->leftJoin('tenant_applications as ta', 'ta.id', '=', 'p.application_id')
                ->leftJoin('properties as prop', 'prop.id', '=', 'ta.property_id')
                ->whereNull('p.deleted_at')
                ->where('p.landlord_id', $landlordId)
                ->selectRaw(
                    'p.id, ? as payment_type, p.invoice_no, p.txn_no, p.amount_cents, p.currency, '.
                    // add/update by tanmay das 29-08-26: the properties join was already here for
                    // property_state (tax); the Property column just reads three more of its columns,
                    // so it costs no extra query. Left join -- a payment whose application or property
                    // row is gone still lists, with the column showing a dash.
                    'p.status, COALESCE(p.paid_at, p.created_at) as txn_date, '.
                    'prop.id as property_id, prop.property_title, prop.property_identifier, prop.property_state, '.
                    $ivIdExpr.' as income_verification_id',
                    [$typeLabel]
                )
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($x) use ($search) {
                        $x->where('p.invoice_no', 'like', '%'.$search.'%')
                          ->orWhere('p.txn_no', 'like', '%'.$search.'%');
                    });
                });
        };

        $bc = $buildQuery('background_check_payments', 'background_check', 'NULL');
        $iv = $buildQuery('income_verification_payments', 'income_verification', 'p.income_verification_id');

        $payments = $bc->unionAll($iv)
            ->orderByDesc('txn_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->appends($request->query());

        // add/update by tanmay das 31-07-26: recompute each row's displayed amount the same
        // way the invoice page does (CanadaTaxService::calculate), so the two never disagree.
        $payments->getCollection()->transform(function ($row) {
            $tax = \App\Services\CanadaTaxService::calculate($row->property_state, round($row->amount_cents / 100, 2));
            $row->invoice_total = $tax['total'];

            return $row;
        });

        return view('landlord.payments.index', [
            'payments' => $payments,
            'search'   => $search,
        ]);
    }

    public function invoice(BackgroundCheckPayment $payment)
    {
        abort_unless($payment->landlord_id === auth()->id(), 403);

        // Build the same variables used by the landlord email so the layout matches
        $amtCents   = (int) $payment->amount_cents;
        $amount     = round($amtCents / 100, 2);

        // add/update by tanmay das 28-07-26: load property before computing tax,
        // its province drives the canada_tax_rates lookup below.
        $application = $payment->application()->with(['property','tenant'])->first();
        $landlord    = optional($application?->property)->user ?? auth()->user();
        $tenantName  = $application?->tenant?->name ?? 'Tenant';
        $appId       = $application?->id ?? $payment->application_id;

        // add/update by tanmay das 28-07-26: replaced the old flat config('billing.hst_rate')
        // calculation with a per-province GST/HST + PST/QST/RST lookup (canada_tax_rates),
        // keyed off the rental property's province (property_state).
        $tax      = \App\Services\CanadaTaxService::calculate($application?->property?->property_state, $amount);
        $subtotal = $tax['subtotal'];
        $hst      = $tax['primary_amount'];
        $total    = $tax['total'];

        // Subject matches the short branded line you adopted
        $brand   = config('app.name', 'AssuredRent');
        $subject = sprintf('%s Receipt: %s (App %s)', $brand, $payment->invoice_no, $appId);

        // Pass the same data keys used by the email view
        $data = [
            'heading'      => 'Payment Receipt / Invoice',
            'landlordName' => $landlord->name ?? 'Landlord',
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
        ];

        // Render a web page that reuses the email invoice partials/structure
        return view('landlord.payments.invoice', [
            'payment' => $payment,
            'data'    => $data,
        ]);
    }
    
    
    // add/update by tanmay das 07-07-26
    private function markBackgroundCheckPending(BackgroundCheckPayment $payment): void
    {
        $application = $payment->application;

        if ($application && empty($application->landlord_background_check_status)) {
            $application->landlord_background_check_status = 'pending';
            $application->save();
        }
    }

    // add/update by tanmay das 01-07-26
    private function sendInvoiceEmails(\App\Models\BackgroundCheckPayment $payment): void
    {
        try {
            $application = $payment->application()->with(['property.user','tenant'])->first();
            // $tenant = TenantProfile::where('user_id', $application->tenant_id)->first();

            $landlord     = $application?->property?->user ?? auth()->user();
            $landlordName = $landlord?->name ?? 'Landlord';
            $landlordId   = $landlord?->landlord_id ?? $payment->landlord_id;

            // $tenantAppId  = (string) ($application?->tenant?->application_id ?? $payment->tenant_id);
            // $getAppId = TenantApplication::where('id', $payment->application_id)->first();
            // $appAppId     = (string) ($application?->application_id ?? $application?->id ?? $payment->application_id);
            $propIdent    = (string) ($application?->property?->property_identifier ?? $payment->property_id);

            $tenantName   = $application?->tenant?->name ?? 'Tenant';
            $tenantId     = $application?->tenant?->tenant_id ?? ' ';
            $appId        = $application?->id ?? $payment->application_id;
            $appIdText    = $application?->application_id ?? (string) $appId;

            // 1) Landlord email (invoice/receipt copy)
            if (!empty($landlord?->email)) {
                Mail::to($landlord->email)->send(
                    new \App\Mail\BackgroundCheckInvoiceMail($payment, $landlord, $tenantName, $tenantId)
                );
            }

            // 2) Admin email(s) — different subject/body but same transaction table
            $adminEmails = array_filter(array_map('trim', explode(',', (string) env('ADMIN_EMAILS', ''))));
            if (!empty($adminEmails)) {
                Mail::to($adminEmails)->send(
                    new \App\Mail\BackgroundCheckInvoiceAdminMail(
                        $payment,
                        $landlordName,
                        (string) $landlordId,
                        $tenantName,
                        (string) $tenantId,
                        $tenantId,
                        $propIdent
                    )
                );
            }

            // 3) Admin status notification — tenant/landlord name, application ID, payment status, background check status
            // TODO: replace static address with env('ADMIN_EMAILS') once testing is done
            if (!empty($adminEmails)) {
                Mail::to($adminEmails)->send(
                    new \App\Mail\BackgroundCheckAdminStatusMail(
                        $payment,
                        $application,
                        $landlordName,
                        $tenantName,
                        (string) $appIdText,
                        (string) $payment->status,
                        (string) ($application?->landlord_background_check_status ?: 'pending')
                    )
                );
            }

        } catch (\Throwable $e) {
            \Log::error('Invoice email failed', [
                'payment_id' => $payment->id,
                'error'      => $e->getMessage()
            ]);
        }
    }

    private function _rem_020726_sendInvoiceEmails(\App\Models\BackgroundCheckPayment $payment): void
    {
        try {
            $application = $payment->application()->with(['property.user','tenant'])->first();
            // $tenant = TenantProfile::where('user_id', $application->tenant_id)->first();

            $landlord     = $application?->property?->user ?? auth()->user();
            $landlordName = $landlord?->name ?? 'Landlord';
            $landlordId   = $landlord?->landlord_id ?? $payment->landlord_id;

            // $tenantAppId  = (string) ($application?->tenant?->application_id ?? $payment->tenant_id);
            // $getAppId = TenantApplication::where('id', $payment->application_id)->first();
            // $appAppId     = (string) ($application?->application_id ?? $application?->id ?? $payment->application_id);
            $propIdent    = (string) ($application?->property?->property_identifier ?? $payment->property_id);

            $tenantName   = $application?->tenant?->name ?? 'Tenant';
            $tenantId   = $application?->tenant?->tenant_id ?? ' ';
            $appId        = $application?->id ?? $payment->application_id;

            // 1) Landlord email (invoice/receipt copy)
            if (!empty($landlord?->email)) {
                Mail::to($landlord->email)->send(
                    new \App\Mail\BackgroundCheckInvoiceMail($payment, $landlord, $tenantName, $tenantId)
                );
            }

            // 2) Admin email(s) — different subject/body but same transaction table
            $adminEmails = array_filter(array_map('trim', explode(',', (string) env('ADMIN_EMAILS', ''))));
            if (!empty($adminEmails)) {
                Mail::to($adminEmails)->send(
                    new \App\Mail\BackgroundCheckInvoiceAdminMail(
                        $payment,
                        $landlordName,
                        (string) $landlordId,    
                        $tenantName,
                        (string) $tenantId,          
                        $tenantId,               
                        $propIdent                 
                    )
                );
            }
        } catch (\Throwable $e) {
            \Log::error('Invoice email failed', [
                'payment_id' => $payment->id,
                'error'      => $e->getMessage()
            ]);
        }
    }


/** Start a Stripe Checkout Session (fixed amount), then redirect to Stripe */
public function createCheckout(Request $request, TenantApplication $application)
{
    abort_unless(optional($application->property)->user_id === auth()->id(), 403);

    // add/update by tanmay das 03-08-26: block a direct POST to this route too if the
    // landlord hasn't accepted the background-check acknowledgement for this application yet.
    // Same "only while landlord_background_check_status is still null" rule as the index/search
    // gate -- once a status is set the landlord has already been through this once.
    if (empty($application->landlord_background_check_status)
        && RequiredDocument::needsAcknowledgment($application, RequiredDocument::CONTEXT_LANDLORD_BACKGROUND_CHECK)) {
        return redirect()->route('landlord.background.index', $application);
    }

    $request->validate([
        'disclaimer' => ['accepted'],
    ]);

    // add/update by tanmay das 28-07-26: landlord's background-check payment charges the
    // background-check fee only -- KYC_CHECK_AMOUNT_CENTS is a separate, tenant-side fee and
    // must not be bundled into this charge (was previously summed in here by mistake).
    $totalAmount = (int) \App\Support\Settings::get('BACKGROUND_CHECK_AMOUNT_CENTS', 500);

    // add/update by tanmay das 01-09-26: Stripe was charging the pre-tax fee only, while the
    // pay button on landlord/background/index and the invoice both quote fee + GST/HST (+ QST/
    // PST/RST). Tax is now added to the charge, resolved from the PROPERTY's province through
    // the same CanadaTaxService both of those use, so the three can't disagree.
    // amount_cents on the payment row deliberately stays the PRE-TAX base: the invoice page,
    // the transactions list and the invoice emails all recompute tax on top of it, so storing
    // the tax-inclusive figure here would tax it a second time.
    $taxBreakdown = \App\Services\CanadaTaxService::calculate(
        optional($application->property)->property_state,
        round($totalAmount / 100, 2)
    );
    $chargeAmount = (int) round($taxBreakdown['total'] * 100);
    $taxAmount    = max(0, $chargeAmount - $totalAmount);
    $taxParts     = \App\Services\CanadaTaxService::labelParts($taxBreakdown);

    // Example: get TenantProfile if you need its IDs in metadata
    // $tenant = TenantProfile::where('user_id', $application->tenant_id)->first();

    // Create a pending payment row
    $payment = BackgroundCheckPayment::create([
        'application_id' => $application->id,
        'landlord_id'    => auth()->id(),
        'property_id'    => $application->property_id,
        'tenant_id'      => $application->tenant_id,
        'status'         => 'pending',
        'client_ip'      => $request->ip(),
        // add/update by tanmay das 28-07-26: store the same DB-driven total (Settings, not .env)
        // that is actually charged via Stripe below, so the invoice never drifts from the charge.
        'amount_cents'   => $totalAmount,
    ]);

    Stripe::setApiKey(config('stripe.secret'));

    // NOTE: If your custom identifiers differ, keep them as you had
    $metadata = [
        'bc_payment_id'  => (string)$payment->id,
        'payment_type'   => 'background_check', // add/update by tanmay das 04-12-26
        'application_id' => (string)($application->application_id ?? $application->id),
        'landlord_id'    => (string)(auth()->user()->landlord_id ?? auth()->id()),
        'property_id'    => (string)($application->property->property_identifier ?? $application->property_id),
        'tenant_id'      => (string)($application?->tenant?->tenant_id ?? ' '),
        'txn_no'         => $payment->txn_no,
        'invoice_no'     => $payment->invoice_no,
        // add/update by tanmay das 01-09-26: the row stores the pre-tax base, so record the
        // split on the Stripe side too -- otherwise amount_cents and the Stripe amount look
        // like they disagree when reconciling.
        'base_cents'     => (string) $totalAmount,
        'tax_cents'      => (string) $taxAmount,
        'charged_cents'  => (string) $chargeAmount,
        'tax_province'   => (string) ($taxBreakdown['province_code'] ?? ''),
        'tax_breakdown'  => $taxParts ? implode(' + ', $taxParts) : 'none',
    ];

    // add/update by tanmay das 01-09-26: the tax is its own line item so the Stripe Checkout
    // page itemises the charge the same way the button and the invoice do, instead of showing
    // one opaque total. Its amount is the difference between the charge and the base rather
    // than the sum of the two rounded tax figures, so the line items always add up to exactly
    // what is charged. A province with no rate on record produces no second line.
    $lineItems = [[
        'quantity'   => 1,
        'price_data' => [
            'currency'     => config('stripe.currency'),
            'unit_amount'  => $totalAmount, // pre-tax fee from database settings
            'product_data' => [
                // add/update by tanmay das 28-07-26: dropped "& KYC Check" -- this charge is background-check-only now
                'name'        => "Background Check for Application #{$application->id}",
                'description' => 'Unlock ON LTB search access',
            ],
        ],
    ]];

    if ($taxAmount > 0) {
        $lineItems[] = [
            'quantity'   => 1,
            'price_data' => [
                'currency'     => config('stripe.currency'),
                'unit_amount'  => $taxAmount,
                'product_data' => [
                    'name'        => $taxParts ? implode(' + ', $taxParts) : 'Tax',
                    'description' => 'Tax for '.($taxBreakdown['province_name'] ?: $taxBreakdown['province_code']),
                ],
            ],
        ];
    }

    $session = CheckoutSession::create([
        'mode'       => 'payment',
        'line_items' => $lineItems,
        'success_url' => route(
            'landlord.applications.background.pay.success',
            [$application, 'payment_id' => $payment->id, 'session_id' => '{CHECKOUT_SESSION_ID}']
        ),
        'cancel_url'  => route('landlord.applications.background.pay.cancel', $application),
        'metadata'    => $metadata,
        'payment_intent_data' => [
            'metadata' => $metadata,
        ],
        'customer_email' => optional(auth()->user())->email,
        'expires_at'     => now()->addMinutes(30)->timestamp,
    ], [
        'idempotency_key' => 'bg-checkout-'.$payment->txn_no,
    ]);

    $payment->update([
        'status'                     => 'created',
        'stripe_checkout_session_id' => $session->id,
    ]);

    // 303 per Stripe docs to avoid resubmission
    return redirect()->away($session->url, 303);
}

    /** Success return URL (verifies + sends invoice if needed) */
    public function success(Request $request, TenantApplication $application)
    {
        abort_unless(optional($application->property)->user_id === auth()->id(), 403);

        $paymentId = $request->integer('payment_id');
        $sessionId = (string) $request->query('session_id', '');

        /** @var BackgroundCheckPayment|null $payment */
        $payment = BackgroundCheckPayment::where('id', $paymentId)
            ->where('application_id', $application->id)
            ->where('landlord_id', auth()->id())
            ->first();

        if (! $payment) {
            return to_route('landlord.background.index', $application)
                ->with('bc_payment_flash', 'Payment reference not found. Please try again.');
        }

        // If webhook already marked succeeded, ensure invoice is sent once before returning.
        if ($payment->status === 'succeeded') {
            // add/update by tanmay das 07-07-26
            $this->markBackgroundCheckPending($payment);

            if (is_null($payment->invoiced_at)) {
                $this->sendInvoiceEmails($payment);
                $payment->forceFill([
                    'invoiced_at' => now(),
                    'paid_at'     => $payment->paid_at ?: now(),
                ])->save();
            }

            return to_route('landlord.background.index', $application)
                ->with('bc_payment_flash', 'Payment verified. You can run the search now.');
        }

        // Use stored session id if the query param is a placeholder or empty.
        $looksPlaceholder = ($sessionId === '' || $sessionId === '{CHECKOUT_SESSION_ID}');
        if ($looksPlaceholder) {
            $sessionId = $payment->stripe_checkout_session_id ?: '';
        }

        try {
            Stripe::setApiKey(config('stripe.secret'));

            if ($sessionId) {
                /** @var \Stripe\Checkout\Session $session */
                $session = \Stripe\Checkout\Session::retrieve([
                    'id'     => $sessionId,
                    'expand' => ['payment_intent.latest_charge'],
                ]);

                $intent = $session->payment_intent;
                $charge = $intent->latest_charge ?? null;

                $update = [
                    'stripe_checkout_session_id' => $session->id,
                    'stripe_payment_intent_id'   => $intent->id ?? null,
                    'stripe_charge_id'           => $charge->id ?? null,
                    'stripe_balance_txn_id'      => $charge->balance_transaction ?? null,
                    'payment_method_type'        => $intent->payment_method_types[0] ?? null,
                    'receipt_url'                => $charge->receipt_url ?? null,
                ];

                $isSucceeded = ($intent?->status === 'succeeded') || ($session->payment_status === 'paid');

                if ($isSucceeded) {
                    $update['status']  = 'succeeded';
                    $update['paid_at'] = $payment->paid_at ?: now();
                } else {
                    $update['status']  = $intent->status ?? $session->payment_status ?? $payment->status;
                }

                $payment->update($update);

                // add/update by tanmay das 07-07-26
                if ($isSucceeded) {
                    $this->markBackgroundCheckPending($payment);
                }

                // Send invoice exactly once
                if ($isSucceeded && is_null($payment->invoiced_at)) {
                    $this->sendInvoiceEmails($payment);
                    $payment->forceFill([
                        'invoiced_at' => now(),
                    ])->save();
                }
            }
        } catch (\Throwable $e) {
            // Log optionally; don't block UX
            // Log::warning('Stripe success verify failed', ['e' => $e->getMessage(), 'session_id' => $sessionId, 'payment_id' => $payment->id]);
        }

        return to_route('landlord.background.index', $application)
            ->with('bc_payment_flash', 'Payment verified (or pending webhook). Refresh if the status hasn’t updated yet.');
    }

    /** Cancel return URL */
    public function cancel(TenantApplication $application)
    {
        abort_unless(optional($application->property)->user_id === auth()->id(), 403);

        return redirect()
            ->route('landlord.applications.background.index', $application)
            ->with('bc_payment_flash', 'Payment canceled.');
    }

    // add/update by tanmay das 04-12-26: the metadata id is only trusted when the payment's own txn_no matches the one
    // sent to Stripe, so an id from another payment table can never pick a background-check payment
    private function byMetadata(int $id, ?string $txnNo): ?BackgroundCheckPayment
    {
        $payment = BackgroundCheckPayment::find($id);

        return ($payment && $txnNo !== null && hash_equals((string) $payment->txn_no, (string) $txnNo)) ? $payment : null;
    }

    /** Webhook: source of truth + email trigger (guarded by invoiced_at) */
    public function webhook(Request $request)
    {
        $sig     = $request->header('Stripe-Signature');
        $payload = $request->getContent();

        try {
            $event = \Stripe\Webhook::constructEvent($payload, $sig, config('stripe.webhook_secret'));
        } catch (\Throwable $e) {
            // Log::error('Stripe webhook error', ['msg' => $e->getMessage()]);
            return response('Invalid', 400);
        }

        // add/update by tanmay das 04-12-26: Stripe sends every event of the account to this one endpoint, including
        // income-verification checkouts. Those are handed to their own controller; before, their metadata id was
        // looked up in background_check_payments and could mark an unrelated background-check payment as paid.
        if (IncomeVerificationPaymentController::isIncomeVerificationObject($event->data->object ?? null)) {
            return app(IncomeVerificationPaymentController::class)->handleStripeEvent($event, $request);
        }

        switch ($event->type) {
            case 'checkout.session.completed': {
                /** @var \Stripe\Checkout\Session $session */
                $session = $event->data->object;

                // Re-retrieve with expand so we can fill all fields
                Stripe::setApiKey(config('stripe.secret'));
                $session = \Stripe\Checkout\Session::retrieve([
                    'id' => $session->id,
                    'expand' => ['payment_intent.latest_charge'],
                ]);

                $intent = $session->payment_intent;
                $charge = $intent->latest_charge ?? null;

                $payment = BackgroundCheckPayment::where('stripe_checkout_session_id', $session->id)->first();
                if (! $payment && isset($session->metadata->bc_payment_id)) {
                    $payment = $this->byMetadata((int)$session->metadata->bc_payment_id, $session->metadata->txn_no ?? null); // add/update by tanmay das 04-12-26: txn_no must match
                }

                if ($payment) {
                    $payment->update([
                        'status'                      => ($session->payment_status === 'paid' || ($intent->status ?? null) === 'succeeded')
                                                        ? 'succeeded'
                                                        : ($intent->status ?? $session->payment_status ?? $payment->status),
                        'stripe_checkout_session_id'  => $session->id,
                        'stripe_payment_intent_id'    => $intent->id ?? null,
                        'stripe_charge_id'            => $charge->id ?? null,
                        'stripe_balance_txn_id'       => $charge->balance_transaction ?? null,
                        'payment_method_type'         => $intent->payment_method_types[0] ?? null,
                        'receipt_url'                 => $charge->receipt_url ?? null,
                        'paid_at'                     => (($intent->status ?? null) === 'succeeded' || ($session->payment_status ?? null) === 'paid')
                                                        ? now()
                                                        : $payment->paid_at,
                        'stripe_payload'              => $request->all(),
                    ]);

                    // add/update by tanmay das 07-07-26
                    if ($payment->status === 'succeeded') {
                        $this->markBackgroundCheckPending($payment);
                    }

                    // Send invoice exactly once
                    if ($payment->status === 'succeeded' && is_null($payment->invoiced_at)) {
                        $this->sendInvoiceEmails($payment);
                        $payment->forceFill([
                            'invoiced_at' => now(),
                            'paid_at'     => $payment->paid_at ?: now(),
                        ])->save();
                    }
                }
                break;
            }

            case 'payment_intent.succeeded': {
                /** @var \Stripe\PaymentIntent $intent */
                $intent = $event->data->object;

                Stripe::setApiKey(config('stripe.secret'));
                $charge = $intent->latest_charge ? \Stripe\Charge::retrieve($intent->latest_charge) : null;

                $payment = BackgroundCheckPayment::where('stripe_payment_intent_id', $intent->id)->first();
                if (! $payment && isset($intent->metadata->bc_payment_id)) {
                    $payment = $this->byMetadata((int)$intent->metadata->bc_payment_id, $intent->metadata->txn_no ?? null); // add/update by tanmay das 04-12-26: txn_no must match
                }

                if ($payment) {
                    $payment->update([
                        'status'                      => 'succeeded',
                        'stripe_payment_intent_id'    => $intent->id,
                        'stripe_charge_id'            => $intent->latest_charge ?? null,
                        'stripe_balance_txn_id'       => $charge?->balance_transaction,
                        'payment_method_type'         => $intent->payment_method_types[0] ?? null,
                        'receipt_url'                 => $charge?->receipt_url,
                        'paid_at'                     => now(),
                        'stripe_payload'              => $request->all(),
                    ]);

                    // add/update by tanmay das 07-07-26
                    $this->markBackgroundCheckPending($payment);

                    // Send invoice exactly once
                    if (is_null($payment->invoiced_at)) {
                        $this->sendInvoiceEmails($payment);
                        $payment->forceFill([
                            'invoiced_at' => now(),
                        ])->save();
                    }
                }
                break;
            }

            case 'payment_intent.payment_failed': {
                /** @var \Stripe\PaymentIntent $intent */
                $intent = $event->data->object;

                $payment = BackgroundCheckPayment::where('stripe_payment_intent_id', $intent->id)->first();
                if (! $payment && isset($intent->metadata->bc_payment_id)) {
                    $payment = $this->byMetadata((int)$intent->metadata->bc_payment_id, $intent->metadata->txn_no ?? null); // add/update by tanmay das 04-12-26: txn_no must match
                }

                if ($payment) {
                    $payment->update([
                        'status'          => 'failed',
                        'failure_code'    => $intent->last_payment_error->code ?? null,
                        'failure_message' => $intent->last_payment_error->message ?? null,
                        'stripe_payload'  => $request->all(),
                    ]);
                }
                break;
            }
        }

        return response()->json(['ok' => true]);
    }
}

<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\BackgroundCheckPayment;
use App\Models\TenantApplication;
use App\Models\TenantProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\BackgroundCheckInvoiceMail;
use Stripe\Stripe;
use Stripe\Checkout\Session as CheckoutSession;

class BackgroundCheckPaymentController extends Controller
{

    public function index(Request $request)
    {
        $payments = BackgroundCheckPayment::where('landlord_id', auth()->id())
            ->latest('id')
            ->paginate(20);

        return view('landlord.payments.index', [
            'payments' => $payments,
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

    $request->validate([
        'disclaimer' => ['accepted'],
    ]);

    // Get amounts directly from database using Settings helper
    $bgAmount = (int) \App\Support\Settings::get('BACKGROUND_CHECK_AMOUNT_CENTS', 500);
    $kycAmount = (int) \App\Support\Settings::get('KYC_CHECK_AMOUNT_CENTS', 0);
    $totalAmount = $bgAmount + $kycAmount;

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
        'application_id' => (string)($application->application_id ?? $application->id),
        'landlord_id'    => (string)(auth()->user()->landlord_id ?? auth()->id()),
        'property_id'    => (string)($application->property->property_identifier ?? $application->property_id),
        'tenant_id'      => (string)($application?->tenant?->tenant_id ?? ' '),
        'txn_no'         => $payment->txn_no,
        'invoice_no'     => $payment->invoice_no,
    ];

    $session = CheckoutSession::create([
        'mode'       => 'payment',
        'line_items' => [[
            'quantity'   => 1,
            'price_data' => [
                'currency'     => config('stripe.currency'),
                'unit_amount'  => $totalAmount, // Use total from database settings
                'product_data' => [
                    'name'        => "Background Check & KYC Check for Application #{$application->id}",
                    'description' => 'Unlock ON LTB search access',
                ],
            ],
        ]],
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
                    $payment = BackgroundCheckPayment::find((int)$session->metadata->bc_payment_id);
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
                    $payment = BackgroundCheckPayment::find((int)$intent->metadata->bc_payment_id);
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
                    $payment = BackgroundCheckPayment::find((int)$intent->metadata->bc_payment_id);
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

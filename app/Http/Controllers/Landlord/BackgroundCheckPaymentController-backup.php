<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\BackgroundCheckPayment;
use App\Models\TenantApplication;
use App\Models\TenantProfile;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Checkout\Session as CheckoutSession;
use Stripe\PaymentIntent;
use Stripe\Charge;
use Stripe\Webhook;

class BackgroundCheckPaymentController extends Controller
{
    /** Start a Stripe Checkout Session (fixed $5), then redirect to Stripe */
    public function createCheckout(Request $request, TenantApplication $application)
    {
        abort_unless(optional($application->property)->user_id === auth()->id(), 403);

        // Optional: ensure they accepted the disclaimer before payment
        $request->validate([
            'disclaimer' => ['accepted'],
        ]);

        $tenant = TenantProfile::where('user_id', $application->tenant_id)->first();


        // Create a pending payment row
        $payment = BackgroundCheckPayment::create([
            'application_id' => $application->id,
            'landlord_id'    => auth()->id(),
            'property_id'    => $application->property_id,
            'tenant_id'      => $application->tenant_id,
            'status'         => 'pending',
            'client_ip'      => $request->ip(),
        ]);

        Stripe::setApiKey(config('stripe.secret'));

        $metadata = [
            'bc_payment_id'  => (string)$payment->id,
            'application_id' => (string)$application->application_id,
            'landlord_id'    => (string)auth()->user()->landlord_id,
            'property_id'    => (string)$application->property->property_identifier,
            'tenant_id'      => (string)$tenant->application_id,
            'txn_no'         => $payment->txn_no,
            'invoice_no'     => $payment->invoice_no,
        ];

        $session = CheckoutSession::create([
            'mode'       => 'payment',
            'line_items' => [[
                'quantity'   => 1,
                'price_data' => [
                    'currency'     => config('stripe.currency'),
                    'unit_amount'  => config('stripe.amount_cents'), // 499
                    'product_data' => [
                        'name'        => "Background Check for Application #{$application->id}",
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
            // Safety against accidental double-clicks
            'idempotency_key' => 'bc-checkout-'.$payment->id,
        ]);

        $payment->update([
            'status'                       => 'created',
            'stripe_checkout_session_id'   => $session->id,
        ]);

        // 303 per Stripe docs to avoid resubmission
        return redirect()->away($session->url, 303);
    }


public function success(Request $request, \App\Models\TenantApplication $application)
{
    abort_unless(optional($application->property)->user_id === auth()->id(), 403);

    $paymentId = $request->integer('payment_id');
    $sessionId = (string) $request->query('session_id', '');

    $payment = \App\Models\BackgroundCheckPayment::where('id', $paymentId)
        ->where('application_id', $application->id)
        ->where('landlord_id', auth()->id())
        ->first();

    if (! $payment) {
        return to_route('landlord.background.index', $application)
            ->with('bc_payment_flash', 'Payment reference not found. Please try again.');
    }

    if ($payment->status === 'succeeded') {
        return to_route('landlord.background.index', $application)
            ->with('bc_payment_flash', 'Payment verified. You can run the search now.');
    }

    // Fallback to the stored session id if the query param is a placeholder or empty
    $looksPlaceholder = ($sessionId === '' || $sessionId === '{CHECKOUT_SESSION_ID}');
    if ($looksPlaceholder) {
        $sessionId = $payment->stripe_checkout_session_id ?: '';
    }

    try {
        \Stripe\Stripe::setApiKey(config('stripe.secret'));

        if ($sessionId) {
            // Expand so we get PI + Charge in one call
            $session = \Stripe\Checkout\Session::retrieve([
                'id' => $sessionId,
                'expand' => ['payment_intent.latest_charge'],
            ]);

            $intent = $session->payment_intent;
            if ($intent) {
                $charge = $intent->latest_charge; // may be null for non-card methods

                $payment->update([
                    'status'                      => ($intent->status === 'succeeded' || $session->payment_status === 'paid') ? 'succeeded' : ($intent->status ?? $session->payment_status ?? $payment->status),
                    'stripe_checkout_session_id'  => $session->id,
                    'stripe_payment_intent_id'    => $intent->id ?? null,
                    'stripe_charge_id'            => $charge->id ?? null,
                    'stripe_balance_txn_id'       => $charge->balance_transaction ?? null,
                    'payment_method_type'         => $intent->payment_method_types[0] ?? null,
                    'receipt_url'                 => $charge->receipt_url ?? null,
                    'paid_at'                     => (($intent->status ?? null) === 'succeeded' || ($session->payment_status ?? null) === 'paid') ? now() : $payment->paid_at,
                ]);
            } else {
                // No PI? For safety still store session id and status from session
                $payment->update([
                    'stripe_checkout_session_id'  => $session->id,
                    'status'                      => ($session->payment_status === 'paid') ? 'succeeded' : ($session->payment_status ?? $payment->status),
                    'paid_at'                     => ($session->payment_status === 'paid') ? now() : $payment->paid_at,
                ]);
            }
        }
    } catch (\Throwable $e) {
        // Optional: \Log::warning('Stripe success verify failed', ['e' => $e->getMessage(), 'session_id' => $sessionId, 'payment_id' => $payment->id]);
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

    public function webhook(Request $request)
{
    $sig = $request->header('Stripe-Signature');
    $payload = $request->getContent();

    try {
        $event = \Stripe\Webhook::constructEvent($payload, $sig, config('stripe.webhook_secret'));
    } catch (\Throwable $e) {
        // \Log::error('Stripe webhook error', ['msg' => $e->getMessage()]);
        return response('Invalid', 400);
    }

    switch ($event->type) {
        case 'checkout.session.completed': {
            /** @var \Stripe\Checkout\Session $session */
            $session = $event->data->object;

            // Re-retrieve with expand so we can fill all fields
            \Stripe\Stripe::setApiKey(config('stripe.secret'));
            $session = \Stripe\Checkout\Session::retrieve([
                'id' => $session->id,
                'expand' => ['payment_intent.latest_charge'],
            ]);

            $intent = $session->payment_intent;
            $charge = $intent->latest_charge ?? null;

            $payment = \App\Models\BackgroundCheckPayment::where('stripe_checkout_session_id', $session->id)->first();
            if (! $payment && isset($session->metadata->bc_payment_id)) {
                $payment = \App\Models\BackgroundCheckPayment::find((int)$session->metadata->bc_payment_id);
            }

            if ($payment) {
                $payment->update([
                    'status'                      => ($session->payment_status === 'paid' || ($intent->status ?? null) === 'succeeded') ? 'succeeded' : ($intent->status ?? $session->payment_status ?? $payment->status),
                    'stripe_checkout_session_id'  => $session->id,
                    'stripe_payment_intent_id'    => $intent->id ?? null,
                    'stripe_charge_id'            => $charge->id ?? null,
                    'stripe_balance_txn_id'       => $charge->balance_transaction ?? null,
                    'payment_method_type'         => $intent->payment_method_types[0] ?? null,
                    'receipt_url'                 => $charge->receipt_url ?? null,
                    'paid_at'                     => (($intent->status ?? null) === 'succeeded' || ($session->payment_status ?? null) === 'paid') ? now() : $payment->paid_at,
                    'stripe_payload'              => $request->all(),
                ]);
            }
            break;
        }

        case 'payment_intent.succeeded': {
            /** @var \Stripe\PaymentIntent $intent */
            $intent = $event->data->object;

            \Stripe\Stripe::setApiKey(config('stripe.secret'));
            $charge = $intent->latest_charge ? \Stripe\Charge::retrieve($intent->latest_charge) : null;

            $payment = \App\Models\BackgroundCheckPayment::where('stripe_payment_intent_id', $intent->id)->first();
            if (! $payment && isset($intent->metadata->bc_payment_id)) {
                $payment = \App\Models\BackgroundCheckPayment::find((int)$intent->metadata->bc_payment_id);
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
            }
            break;
        }

        case 'payment_intent.payment_failed': {
            /** @var \Stripe\PaymentIntent $intent */
            $intent = $event->data->object;

            $payment = \App\Models\BackgroundCheckPayment::where('stripe_payment_intent_id', $intent->id)->first();
            if (! $payment && isset($intent->metadata->bc_payment_id)) {
                $payment = \App\Models\BackgroundCheckPayment::find((int)$intent->metadata->bc_payment_id);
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

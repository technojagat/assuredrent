<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\IncomeVerificationPayment;
use App\Models\TenantApplication;
use App\Models\TenantProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\IncomeVerificationInvoiceMail;
use Stripe\Stripe;
use Stripe\Checkout\Session as CheckoutSession;
use App\Models\IncomeVerification;

class IncomeVerificationPaymentController extends Controller
{

	public function index(Request $request)
	{
		$payments = IncomeVerificationPayment::where('landlord_id', auth()->id())
			->latest('id')
			->paginate(20);

		return view('landlord.financial_payment.index', [
			'payments' => $payments,
		]);
	}

	public function invoice(IncomeVerificationPayment $payment)
	{
		abort_unless($payment->landlord_id === auth()->id(), 403);

		// Build the same variables used by the landlord email so the layout matches
		$amtCents   = (int) $payment->amount_cents;
		$amount     = round($amtCents / 100, 2);

		$application = $payment->application()->with(['property', 'tenant'])->first();

		// add/update by tanmay das 31-07-26: replaced the old flat config('billing.hst_rate')
		// calculation with a per-province GST/HST + PST/QST/RST lookup (canada_tax_rates),
		// keyed off the rental property's province (property_state) -- same as the
		// background-check invoice (Landlord\BackgroundCheckPaymentController::invoice()).
		$tax      = \App\Services\CanadaTaxService::calculate($application?->property?->property_state, $amount);
		$subtotal = $tax['subtotal'];
		$hst      = $tax['primary_amount'];
		$total    = $tax['total'];
		$landlord    = optional($application?->property)->user ?? auth()->user();
		$tenantName  = $application?->tenant?->name ?? 'Tenant';
		$appId       = $application?->id ?? $payment->application_id;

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
			// add/update by tanmay das 31-07-26: dynamic GST/HST label + rate (was hardcoded "HST")
			'taxLabel'     => $tax['primary_label'],
			'taxRatePct'   => round($tax['primary_rate'] * 100, 2),
			'hstRatePct'   => round($tax['primary_rate'] * 100, 2),
			'hst'          => number_format($hst, 2),
			// add/update by tanmay das 31-07-26: PST/QST/RST row (only rendered when the province levies one)
			'pstLabel'     => $tax['pst_label'],
			'pstRatePct'   => round($tax['pst_rate'] * 100, 2),
			'pstAmount'    => number_format($tax['pst_amount'], 2),
			'total'        => number_format($total, 2),
			'issuerLine'   => config('billing.issuer_line'),
			'paidWith'     => ucfirst($payment->payment_method_type ?: 'card') . ' $' . number_format($total, 2) . ' (CAD)',
			'receiptUrl'   => $payment->receipt_url,
			'subject'      => $subject,
		];

		// Render a web page that reuses the email invoice partials/structure
		return view('landlord.financial_payment.invoice', [
			'payment' => $payment,
			'data'    => $data,
		]);
	}

	private function sendInvoiceEmails(\App\Models\IncomeVerificationPayment $payment): void
	{
		try {
			$application = $payment->application()->with(['property.user', 'tenant'])->first();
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
				// add/update by tanmay das 24-10-26: sendNow -- the mailable is ShouldQueue, so send() queued it and
				// the live server has no queue worker
				Mail::to($landlord->email)->sendNow(
					new \App\Mail\IncomeVerificationInvoiceMail($payment, $landlord, $tenantName, $tenantId)
				);
			}

			// 2) Admin email(s) — different subject/body but same transaction table
			// add/update by tanmay das 24-10-26: admin/settings first -- env() is empty once config is cached
			$adminEmails = array_filter(array_map('trim', explode(',', (string) (\App\Support\Settings::get('ADMIN_EMAILS') ?: env('ADMIN_EMAILS', '')))));
			if (!empty($adminEmails)) {
				Mail::to($adminEmails)->sendNow(
					new \App\Mail\IncomeVerificationInvoiceAdminMail(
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
			Log::error('Invoice email failed', [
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

		// add/update by tanmay das 21-08-26: one source of truth for the fee -- the dedicated
		// "Income verification fee" setting, falling back to the old background-check + KYC
		// total when it is unset. Same helper the landlord pages display, so the figure the
		// landlord sees and the figure Stripe charges can no longer drift apart.
		$totalAmount = IncomeVerificationPayment::feeCents();

		// add/update by tanmay das 01-09-26: Stripe was charging the pre-tax fee only, while the
		// invoice (invoice() above) bills fee + GST/HST (+ QST/PST/RST) -- so the receipt
		// overstated what was actually collected. Tax is now added to the charge, resolved from
		// the PROPERTY's province through the same CanadaTaxService the invoice uses.
		// amount_cents on the payment row deliberately stays the PRE-TAX base: the invoice page,
		// the merged transactions list and the invoice emails all recompute tax on top of it, so
		// storing the tax-inclusive figure here would tax it a second time.
		$taxBreakdown = \App\Services\CanadaTaxService::calculate(
			optional($application->property)->property_state,
			round($totalAmount / 100, 2)
		);
		$chargeAmount = (int) round($taxBreakdown['total'] * 100);
		$taxAmount    = max(0, $chargeAmount - $totalAmount);
		$taxParts     = \App\Services\CanadaTaxService::labelParts($taxBreakdown);

		// Example: get TenantProfile if you need its IDs in metadata
		// $tenant = TenantProfile::where('user_id', $application->tenant_id)->first();

		$incomeVerification = IncomeVerification::where('application_id', $application->id)
			->where('landlord_id', auth()->id())
			->where('status', 'verified')
			->first();

		if (! $incomeVerification) {
			return back()->with('error', 'The tenant income verification has not been completed yet. Payment is available only after the verification is verified.');
		}

		// Create a pending payment row
		$payment = $incomeVerification->payments()->create([
			'application_id' => $application->id,
			'landlord_id'    => auth()->id(),
			'property_id'    => $application->property_id,
			'tenant_id'      => $application->tenant_id,
			'status'         => 'pending',
			'client_ip'      => $request->ip(),
			// Persist what is actually being charged. Previously this was left to the model's
			// creating() default, which read BACKGROUND_CHECK_AMOUNT_CENTS straight from .env
			// and so could disagree with the amount sent to Stripe.
			'amount_cents'   => $totalAmount,
		]);

		Stripe::setApiKey(config('stripe.secret'));

		// NOTE: If your custom identifiers differ, keep them as you had
		$metadata = [
			// add/update by tanmay das 04-12-26: own key + type, so the shared Stripe webhook can tell this payment apart
			// from a background-check one (it used to send 'bc_payment_id')
			'iv_payment_id'  => (string)$payment->id,
			'payment_type'   => 'income_verification',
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
		// page itemises the charge the same way the button and the invoice do. Its amount is the
		// difference between the charge and the base rather than the sum of the two rounded tax
		// figures, so the line items always add up to exactly what is charged. A province with
		// no rate on record produces no second line.
		$lineItems = [[
			'quantity'   => 1,
			'price_data' => [
				'currency'     => config('stripe.currency'),
				'unit_amount'  => $totalAmount, // pre-tax fee from database settings
				'product_data' => [
					'name'        => "Income Verification Report - Application #{$application->id}",
					'description' => 'Access income verification report',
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
				'landlord.applications.financial.pay.success',
				[$application, 'payment_id' => $payment->id, 'session_id' => '{CHECKOUT_SESSION_ID}']
			),
			'cancel_url'  => route('landlord.applications.financial.pay.cancel', $application),
			'metadata'    => $metadata,
			'payment_intent_data' => [
				'metadata' => $metadata,
			],
			'customer_email' => optional(auth()->user())->email,
			'expires_at'     => now()->addMinutes(30)->timestamp,
		], [
			'idempotency_key' => 'iv-checkout-' . $payment->id, // add/update by tanmay das 04-12-26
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

		/** @var IncomeVerificationPayment|null $payment */
		$payment = IncomeVerificationPayment::where('id', $paymentId)
			->where('application_id', $application->id)
			->where('landlord_id', auth()->id())
			->first();

		if (! $payment) {
			return to_route('landlord.financial.index', $application)
				->with('bc_payment_flash', 'Payment reference not found. Please try again.');
		}

		// If webhook already marked succeeded, ensure invoice is sent once before returning.
		if ($payment->status === 'succeeded') {
			if (is_null($payment->invoiced_at)) {
				$this->sendInvoiceEmails($payment);
				$payment->forceFill([
					'invoiced_at' => now(),
					'paid_at'     => $payment->paid_at ?: now(),
				])->save();
			}

			return to_route('landlord.financial.index', $application)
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
					$update['report_unlocked_at']   = now();
				} else {
					$update['status']  = $intent->status ?? $session->payment_status ?? $payment->status;
				}

				$payment->update($update);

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

		return to_route('landlord.financial.index', $application)
			->with('bc_payment_flash', 'Payment verified (or pending webhook). Refresh if the status hasn’t updated yet.');
	}

	/** Cancel return URL */
	public function cancel(TenantApplication $application)
	{
		abort_unless(optional($application->property)->user_id === auth()->id(), 403);

		return redirect()
			->route('landlord.financial.index', $application)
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
			Log::error('Stripe webhook error', ['msg' => $e->getMessage()]);
			return response('Invalid', 400);
		}

		return $this->handleStripeEvent($event, $request);
	}

	/**
	 * add/update by tanmay das 04-12-26: true when a Stripe object (checkout session / payment intent) belongs to an
	 * income-verification payment. Older sessions carry only 'bc_payment_id', but their txn_no starts with 'IVP-'.
	 */
	public static function isIncomeVerificationObject($object): bool
	{
		$meta = $object->metadata ?? null;
		if (! $meta) {
			return false;
		}

		return ($meta->payment_type ?? null) === 'income_verification'
			|| isset($meta->iv_payment_id)
			|| str_starts_with((string) ($meta->txn_no ?? ''), 'IVP-');
	}

	// add/update by tanmay das 04-12-26: metadata id trusted only when the payment's txn_no matches the one sent to Stripe
	private function byMetadata($meta): ?IncomeVerificationPayment
	{
		$id = (int) ($meta->iv_payment_id ?? $meta->bc_payment_id ?? 0);
		$payment = $id ? IncomeVerificationPayment::find($id) : null;
		$txnNo = $meta->txn_no ?? null;

		return ($payment && $txnNo !== null && hash_equals((string) $payment->txn_no, (string) $txnNo)) ? $payment : null;
	}

	/**
	 * add/update by tanmay das 04-12-26: event handling, shared by webhook() and the background-check webhook (Stripe
	 * posts every event of the account to that endpoint). Before, no route reached webhook() at all, so a payment
	 * was only marked paid if the landlord came back to the success page.
	 */
	public function handleStripeEvent($event, Request $request)
	{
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

					$payment = IncomeVerificationPayment::where('stripe_checkout_session_id', $session->id)->first();
					if (! $payment) {
						$payment = $this->byMetadata($session->metadata ?? null);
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
								? ($payment->paid_at ?: now())
								: $payment->paid_at,
							'stripe_payload'              => $request->all(),
						]);

						// add/update by tanmay das 04-12-26: same unlock stamp the success page sets
						if ($payment->status === 'succeeded' && ! $payment->report_unlocked_at) {
							$payment->forceFill(['report_unlocked_at' => now()])->save();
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

					$payment = IncomeVerificationPayment::where('stripe_payment_intent_id', $intent->id)->first();
					if (! $payment) {
						$payment = $this->byMetadata($intent->metadata ?? null);
					}

					if ($payment) {
						$payment->update([
							'status'                      => 'succeeded',
							'stripe_payment_intent_id'    => $intent->id,
							'stripe_charge_id'            => $intent->latest_charge ?? null,
							'stripe_balance_txn_id'       => $charge?->balance_transaction,
							'payment_method_type'         => $intent->payment_method_types[0] ?? null,
							'receipt_url'                 => $charge?->receipt_url,
							'paid_at'                     => $payment->paid_at ?: now(),
							'report_unlocked_at'          => $payment->report_unlocked_at ?: now(), // add/update by tanmay das 04-12-26
							'stripe_payload'              => $request->all(),
						]);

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

					$payment = IncomeVerificationPayment::where('stripe_payment_intent_id', $intent->id)->first();
					if (! $payment) {
						$payment = $this->byMetadata($intent->metadata ?? null);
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

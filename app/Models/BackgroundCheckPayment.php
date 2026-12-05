<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BackgroundCheckPayment extends Model
{
    protected $fillable = [
        'application_id','landlord_id','property_id','tenant_id',
        'currency','amount_cents','entry_type','status','txn_no','invoice_no',
        'stripe_checkout_session_id','stripe_payment_intent_id','stripe_charge_id','stripe_balance_txn_id',
        'payment_method_type','receipt_url','client_ip','paid_at','failure_code','failure_message','stripe_payload',
        'invoiced_at',
    ];

    protected $casts = [
        'paid_at'        => 'datetime',
        'invoiced_at'    => 'datetime',
        'stripe_payload' => 'array',
    ];

    public function application() { return $this->belongsTo(TenantApplication::class, 'application_id'); }

    protected static function booted()
    {
        static::creating(function (self $m) {
            // add/update by tanmay das 28-07-26: only fall back to the flat .env-backed config
            // default when the caller hasn't already set amount_cents explicitly (BackgroundCheckPaymentController::createCheckout()
            // now passes the real DB-driven Settings total -- background check fee + KYC fee, matching what Stripe actually charges).
            // Previously this line unconditionally overwrote amount_cents with config('stripe.amount_cents'),
            // which reads only BACKGROUND_CHECK_AMOUNT_CENTS from .env and ignores the admin Settings page value.
            if (empty($m->amount_cents)) {
                $m->amount_cents = config('stripe.amount_cents');
            }
            $m->currency     = config('stripe.currency');
            $m->entry_type   = 'debit';
            $m->txn_no       = 'BC'.now()->format('YmdHis').strtoupper(Str::random(6));
        });

        static::created(function (self $m) {
            $m->invoice_no = 'BC-'.now()->format('Y').'-'.str_pad((string)$m->id, 6, '0', STR_PAD_LEFT);
            $m->save();
        });
    }
}

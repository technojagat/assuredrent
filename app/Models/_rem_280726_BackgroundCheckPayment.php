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
            $m->amount_cents = config('stripe.amount_cents');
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

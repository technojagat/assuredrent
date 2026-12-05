<?php

namespace App\Models;

use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class IncomeVerificationPayment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'income_verification_id',
        'application_id',
        'landlord_id',
        'property_id',
        'tenant_id',

        'currency',
        'amount_cents',

        'status',

        'txn_no',
        'invoice_no',

        'stripe_checkout_session_id',
        'stripe_payment_intent_id',
        'stripe_charge_id',
        'stripe_balance_txn_id',

        'payment_method_type',
        'receipt_url',

        'client_ip',

        'paid_at',
        'invoiced_at',        // add/update by tanmay das 04-12-26
        'report_unlocked_at', // add/update by tanmay das 04-12-26: was missing, so update() never saved it

        'failure_code',
        'failure_message',

        'stripe_payload',
    ];

    protected $casts = [
        'amount_cents'  => 'integer',
        'paid_at'       => 'datetime',
        'invoiced_at'   => 'datetime', // add/update by tanmay das 04-12-26
        'report_unlocked_at' => 'datetime',
        'stripe_payload' => 'array',
    ];

    public function incomeVerification()
    {
        return $this->belongsTo(IncomeVerification::class);
    }

    public function application()
    {
        return $this->belongsTo(TenantApplication::class);
    }

    public function landlord()
    {
        return $this->belongsTo(User::class, 'landlord_id');
    }

    public function tenant()
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public const STATUS_PENDING = 'pending';
    public const STATUS_CREATED = 'created';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SUCCEEDED = 'succeeded';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_SUCCEEDED);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }


    /**
     * add/update by tanmay das 21-08-26: the income-verification fee, in cents.
     *
     * Single source of truth for the Stripe charge, the amount stored on the payment row and
     * the figure shown on the landlord financial-check pages -- those three used to derive it
     * separately and could disagree.
     *
     * Falls back to the old BACKGROUND_CHECK_AMOUNT_CENTS + KYC_CHECK_AMOUNT_CENTS sum when
     * the dedicated setting has not been filled in yet, so an unset value can never silently
     * turn the fee into $0.00.
     */
    public static function feeCents(): int
    {
        $own = (int) Settings::get('INCOME_VERIFICATION_AMOUNT_CENTS', 0);

        if ($own > 0) {
            return $own;
        }

        return (int) Settings::get('BACKGROUND_CHECK_AMOUNT_CENTS', config('assured.bg.amount_cents', 0))
             + (int) Settings::get('KYC_CHECK_AMOUNT_CENTS', config('assured.kyc.amount_cents', 0));
    }

    protected static function booted()
    {
        static::creating(function (self $m) {

            $m->amount_cents ??= self::feeCents();
            $m->currency ??= config('stripe.currency');

            $m->txn_no ??= 'IVP-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6));
        });

        static::created(function (self $m) {

            if (!$m->invoice_no) {
                $m->invoice_no = 'IV-' . now()->format('Y') . '-' . str_pad($m->id, 6, '0', STR_PAD_LEFT);
                $m->saveQuietly();
            }
        });
    }
}

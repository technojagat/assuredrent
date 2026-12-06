<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IncomeVerification extends Model
{
    protected $fillable = [
        'application_id',
        'landlord_id',
        'property_id',
        'tenant_id',

        'reference_id',
        'request_guid',
        'iframe_url',

        'username',
        'password',

        'status',

        'email_sent_at',
        'reminder_sent_at',
        'verified_at',
        'expires_at',
        'last_synced_at',

        'api_request',
        'api_response',

        'webhook_payload',
        'webhook_received_at',

        'sync_attempts',
        'failure_reason',
        'report_unlocked_at',
    ];

    protected $casts = [
        'api_request'          => 'array',
        'api_response'         => 'array',
        'webhook_payload'      => 'array',

        'email_sent_at'        => 'datetime',
        'reminder_sent_at'     => 'datetime',
        'verified_at'          => 'datetime',
        'expires_at'           => 'datetime',
        'last_synced_at'       => 'datetime',
        'webhook_received_at'  => 'datetime',
        'report_unlocked_at'   => 'datetime',

        // 'username'             => 'encrypted',
        // 'password'             => 'encrypted',
    ];

    public function application()
    {
        return $this->belongsTo(TenantApplication::class, 'application_id');
    }

    public function landlord()
    {
        return $this->belongsTo(User::class, 'landlord_id');
    }

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function tenant()
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function payments()
    {
        return $this->hasMany(IncomeVerificationPayment::class);
    }


    public const STATUS_PENDING      = 'pending';
    public const STATUS_EMAIL_SENT   = 'email_sent';
    public const STATUS_IN_PROGRESS  = 'in_progress';
    public const STATUS_VERIFIED     = 'verified';
    public const STATUS_FAILED       = 'failed';
    public const STATUS_EXPIRED      = 'expired';
    public const STATUS_CANCELLED    = 'cancelled';


    /**
     * Active verifications.
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            self::STATUS_EMAIL_SENT,
            self::STATUS_IN_PROGRESS,
        ]);
    }

    /**
     * Eligible for reminder email.
     */
    public function scopePendingReminder($query)
    {
        return $query->active()
            ->whereNull('reminder_sent_at')
            ->whereDate('email_sent_at', '<=', now()->subDays(3));
    }

    /**
     * Eligible for expiration.
     */
    public function scopePendingExpiration($query)
    {
        return $query->active()
            ->where('expires_at', '<=', now());
    }

    /**
     * Already verified.
     */
    public function scopeVerified($query)
    {
        return $query->where('status', self::STATUS_VERIFIED);
    }

    /**
     * Failed verifications.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }
}
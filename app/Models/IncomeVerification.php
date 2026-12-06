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
        'requested_by', // add/update by tanmay das 04-12-26: 'landlord' | 'tenant'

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

        // add/update by tanmay das 04-12-26: Inverite credentials are encrypted; older plain-text rows still read
        'username'             => \App\Casts\EncryptedOrPlain::class,
        'password'             => \App\Casts\EncryptedOrPlain::class,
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

    // add/update by tanmay das 04-12-26: the consent a tenant accepted before starting their own verification
    public function requiredDocumentAcknowledgments()
    {
        return $this->morphMany(RequiredDocumentAcknowledgment::class, 'acknowledgable');
    }

    public const REQUESTED_BY_LANDLORD = 'landlord';
    public const REQUESTED_BY_TENANT   = 'tenant';

    /** add/update by tanmay das 04-12-26: started by the tenant from their own profile (no application / landlord) */
    public function isSelfRequested(): bool
    {
        return $this->requested_by === self::REQUESTED_BY_TENANT;
    }

    /**
     * add/update by tanmay das 04-12-26: latest income verification a tenant completed themselves (from their profile),
     * keyed by tenant id. Shown to landlords as "income verified by the tenant" -- status and date only; the income
     * figures stay behind the landlord's own paid report.
     *
     * @return \Illuminate\Support\Collection<int, \Carbon\Carbon> tenant_id => verified_at
     */
    public static function selfVerifiedAt(array $tenantIds)
    {
        if (! $tenantIds) {
            return collect();
        }

        return static::whereIn('tenant_id', $tenantIds)
            ->where('requested_by', self::REQUESTED_BY_TENANT)
            ->where('status', self::STATUS_VERIFIED)
            ->orderBy('verified_at')
            ->get(['tenant_id', 'verified_at', 'updated_at'])
            ->mapWithKeys(fn ($v) => [(int) $v->tenant_id => $v->verified_at ?: $v->updated_at]);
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
     * add/update by tanmay das 04-12-26: the link the tenant gets (email, reminder, dashboard). It goes through our own
     * signed route, which marks the request "in progress" and then forwards to Inverite.
     */
    public function tenantStartUrl(): string
    {
        return \Illuminate\Support\Facades\URL::signedRoute('income-verification.start', ['verification' => $this->id]);
    }

    /** add/update by tanmay das 04-12-26: link still usable by the tenant */
    public function isOpenForTenant(): bool
    {
        return in_array($this->status, [self::STATUS_EMAIL_SENT, self::STATUS_IN_PROGRESS], true)
            && filled($this->iframe_url)
            && (! $this->expires_at || $this->expires_at->isFuture());
    }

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
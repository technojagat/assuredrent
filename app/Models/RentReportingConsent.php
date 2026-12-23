<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * add/update by tanmay das 22-12-26: tenant consent for Rent Payment Reporting (FrontLobby). The landlord requests it
 * from the applicants page (only once the agreement number exists), the tenant approves/declines through a tokenised
 * link while logged in as that tenant.
 */
class RentReportingConsent extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_DECLINED = 'declined';

    /** Wording the tenant agrees to (snapshot stored on the row when they respond). */
    public const CONSENT_TEXT = 'I authorize my landlord to report my rent payment history for this tenancy, including missed '
        . 'or late rent payments, to FrontLobby, a rent reporting bureau, through AssuredRent. I understand this information '
        . 'may appear on my credit file and rental history.';

    protected $fillable = [
        'application_id', 'tenant_id', 'landlord_id', 'property_id', 'agreement_id',
        'token', 'status', 'request_count', 'requested_at', 'requested_ip',
        'responded_at', 'responded_ip', 'responded_user_agent', 'consent_text',
        'requested_timezone', 'responded_timezone', // add/update by tanmay das 22-12-26
    ];

    protected $casts = [
        'request_count' => 'integer',
        'requested_at'  => 'datetime',
        'responded_at'  => 'datetime',
    ];

    protected $hidden = ['token'];

    public function application()
    {
        return $this->belongsTo(TenantApplication::class, 'application_id');
    }

    public function tenant()
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function landlord()
    {
        return $this->belongsTo(User::class, 'landlord_id');
    }

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function reports()
    {
        return $this->hasMany(RentPaymentReport::class, 'consent_id');
    }

    // add/update by tanmay das 22-12-26: tracked months and the audit trail
    public function records()
    {
        return $this->hasMany(RentPaymentRecord::class, 'consent_id');
    }

    public function events()
    {
        return $this->hasMany(RentReportingEvent::class, 'consent_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isDeclined(): bool
    {
        return $this->status === self::STATUS_DECLINED;
    }

    public static function newToken(): string
    {
        return Str::random(64);
    }

    /** [bootstrap colour, text] for the applicant card. */
    public static function badgeFor(?self $consent): array
    {
        return match ($consent?->status) {
            self::STATUS_PENDING  => ['warning', 'Consent Pending'],
            self::STATUS_APPROVED => ['success', 'Consent Approved'],
            self::STATUS_DECLINED => ['danger', 'Declined'],
            default               => ['light', 'Not requested'],
        };
    }

    /** @return Collection<int, self> keyed by application_id */
    public static function forApplications($applicationIds, ?int $landlordId = null): Collection
    {
        $ids = collect($applicationIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return self::whereIn('application_id', $ids)
            ->when($landlordId, fn ($q) => $q->where('landlord_id', $landlordId))
            ->get()
            ->keyBy('application_id');
    }
}

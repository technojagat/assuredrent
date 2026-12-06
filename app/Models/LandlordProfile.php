<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// add/update by tanmay das 30-11-26: Landlord onboarding & admin moderation profile
class LandlordProfile extends Model
{
    public const STATUS_INCOMPLETE = 'Incomplete';
    public const STATUS_PENDING    = 'Pending';
    public const STATUS_APPROVED   = 'Approved';
    public const STATUS_REJECTED   = 'Rejected';

    protected $fillable = [
        'user_id',
        'status',
        'date_of_birth',
        'admin_note',
        'kyc_acknowledgment_id',
        'submitted_at',
        'submission_timezone',
        'approved_at',
        'approved_by',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'submitted_at'  => 'datetime',
        'approved_at'   => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function requiredDocumentAcknowledgments()
    {
        return $this->morphMany(RequiredDocumentAcknowledgment::class, 'acknowledgable');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /** add/update by tanmay das 02-12-26 - approved profiles whose landlord's latest KYC is not approved (or not started) */
    public function scopeApprovedWithoutKyc($query)
    {
        return $query->where('status', 'Approved')
            ->whereHas('user', fn ($u) => $u->whereDoesntHave('kycVerification', fn ($k) => $k->where('status', TenantKycVerification::STATUS_APPROVED)));
    }
}

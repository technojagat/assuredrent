<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// add/update by tanmay das 03-08-26
use App\Models\LandlordProfile;
use App\Models\RequiredDocument;
use App\Models\RequiredDocumentAcknowledgment;
use App\Models\TenantProfile;

class TenantKycVerification extends Model
{
    protected $table = 'tenant_kyc_verifications';

    protected $fillable = [
        'user_id',
        'session_id',
        'workflow_id',
        'status',
        'verification_data',
        'webhook_data',
        'started_at',
        'completed_at',
        'expires_at',
        'kyc_name',           
        'rejection_reason',
        // add/update by tanmay das 10-10-26: ID name vs registered name (App\Services\KycNameMatcher)
        'id_first_name',
        'id_last_name',
        'id_full_name',
        // add/update by tanmay das 30-11-26: ID Date of Birth & document type from Didit OCR
        'id_date_of_birth',
        'id_document_type',
        'name_match_status',
        'name_match_reason',
        'name_checked_at',
    ];

    protected $casts = [
        'verification_data' => 'array',
        'webhook_data' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'expires_at' => 'datetime',
        'id_date_of_birth' => 'date', // add/update by tanmay das 30-11-26
        'name_checked_at' => 'datetime', // add/update by tanmay das 10-10-26
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_PENDING_REVIEW = 'pending_review'; 
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED = 'expired';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    // add/update by tanmay das 03-08-26: single hook for "the KYC check is done/complete" --
    // fires for every existing place that sets completed_at (webhook auto-approve -> pending_review,
    // webhook auto-decline -> rejected, AdminKycReviewController::approve()/reject()) without
    // duplicating this logic at each of those call sites. Stamps tenant_profiles.kyc_acknowledgment_id
    // from the tenant's most recent acceptance for this context -- only once, only if not already set.
    // add/update by tanmay das 30-11-26: extended to stamp landlord_profiles.kyc_acknowledgment_id
    // and sync verified id_date_of_birth onto landlord_profiles.date_of_birth on approval.
    protected static function booted(): void
    {
        static::saved(function (self $verification) {
            $user = $verification->user;

            // add/update by tanmay das 03-12-26: landlord KYC just approved -> fetch the date of birth from Didit now.
            // A failure never blocks the approval; the hourly kyc:backfill-dob tries again.
            if ($user && $user->role === 'landlord' && $verification->status === self::STATUS_APPROVED
                && $verification->wasChanged('status') && ! $verification->id_date_of_birth) {
                try {
                    app(\App\Services\KycNameMatcher::class)->storeIdMeta($verification);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('KYC DOB fetch failed', ['kyc_id' => $verification->id, 'error' => $e->getMessage()]);
                }
            }

            if ($verification->status === self::STATUS_APPROVED && $verification->id_date_of_birth) {
                $llProfile = LandlordProfile::where('user_id', $verification->user_id)->first();
                if ($llProfile && optional($llProfile->date_of_birth)->toDateString() !== $verification->id_date_of_birth->toDateString()) {
                    $llProfile->forceFill(['date_of_birth' => $verification->id_date_of_birth->toDateString()])->save();
                }
            }

            if (! $verification->wasChanged('completed_at') || ! $verification->completed_at) {
                return;
            }

            if ($user && $user->role === 'landlord') {
                $llProfile = LandlordProfile::where('user_id', $verification->user_id)->first();
                if ($llProfile && ! $llProfile->kyc_acknowledgment_id) {
                    $acknowledgment = RequiredDocumentAcknowledgment::where('acknowledgable_type', LandlordProfile::class)
                        ->where('acknowledgable_id', $llProfile->id)
                        ->where('context', RequiredDocument::CONTEXT_LANDLORD_KYC_VERIFICATION)
                        ->latest()
                        ->first();

                    if ($acknowledgment) {
                        $llProfile->forceFill(['kyc_acknowledgment_id' => $acknowledgment->id])->save();
                    }
                }
                return;
            }

            $profile = TenantProfile::where('user_id', $verification->user_id)->first();
            if (! $profile || $profile->kyc_acknowledgment_id) {
                return;
            }

            $acknowledgment = RequiredDocumentAcknowledgment::where('acknowledgable_type', TenantProfile::class)
                ->where('acknowledgable_id', $profile->id)
                ->where('context', RequiredDocument::CONTEXT_TENANT_KYC_VERIFICATION)
                ->latest()
                ->first();

            if ($acknowledgment) {
                $profile->forceFill(['kyc_acknowledgment_id' => $acknowledgment->id])->save();
            }
        });
    }

    public function isPendingReview(): bool
    {
        return $this->status === self::STATUS_PENDING_REVIEW;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /** add/update by tanmay das 02-12-26 - [label, badge class] for a KYC status; null = not started */
    public static function statusBadge(?string $status): array
    {
        return match ($status) {
            self::STATUS_APPROVED       => ['Verified', 'badge-success'],
            self::STATUS_PENDING_REVIEW => ['Pending Review', 'badge-info'],
            self::STATUS_PENDING        => ['In Progress', 'badge-warning'],
            self::STATUS_REJECTED       => ['Rejected', 'badge-danger'],
            self::STATUS_EXPIRED        => ['Expired', 'badge-secondary'],
            default                     => ['Not Started', 'badge-secondary'],
        };
    }
}
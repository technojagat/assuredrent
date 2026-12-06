<?php
// app/Models/User.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Mass assignable attributes.
     */
    protected $fillable = [
        // Legacy/general
        'name',
        'email',
        'password',
        'status',
        'role',
        'landlord_id',
        'tenant_id',

        // Phone & OTP
        'mobile',
        'otp',
        'otp_expires_at',
        'is_verified',

        // Address pieces
        'user_address',      // Store the selected address
        'house_no',
        'street_name',
        'country',           // Now text
        'province',          // Now text
        'city',              // Now text
        'postal_code',       // NEW: postal code field

        // NEW name parts & avatar
        'first_name',
        'middle_name',
        'date_of_birth', // add/update by tanmay das 30-11-26
        'last_name',
        'avatar',

        'registration_ip',
        'registration_user_agent',
        'registration_timezone', // add/update by tanmay das 27-10-26
        'last_login_ip',
        'last_login_user_agent',
        'last_login_at',
        'last_otp_request_ip',
    ];

    /**
     * Hidden attributes for arrays.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casts.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at'    => 'datetime',
            'is_verified'       => 'boolean',
            'password'          => 'hashed',
            'last_login_at'     => 'datetime',
            'date_of_birth'     => 'date', // add/update by tanmay das 30-11-26
        ];
    }

    /**
     * Append computed attributes automatically.
     */
    // add/update by tanmay das 05-11-26: applications on this landlord's properties not opened yet
    public function landlordNewApplicationsCount(): int
    {
        return \Illuminate\Support\Facades\DB::table('tenant_applications as ta')
            ->join('properties as p', 'p.id', '=', 'ta.property_id')
            ->where('p.user_id', $this->id)
            ->whereNotExists(function ($q) {
                $q->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('property_application_engagements as e')
                    ->whereColumn('e.tenant_application_id', 'ta.id');
            })
            ->count();
    }

    protected $appends = [
        'display_name',
        'avatar_url',
    ];

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    /**
     * Get a friendly display name: "First Middle Last" (falls back to legacy 'name').
     */
    public function getDisplayNameAttribute(): string
    {
        $full = trim(
            trim(($this->first_name ?? '') . ' ' . ($this->middle_name ?? '')) . ' ' . ($this->last_name ?? '')
        );

        return $full !== '' ? $full : (string) ($this->name ?? '');
    }

    /**
     * Public URL to the avatar image (or null if not set).
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if (!$this->avatar) return null;
        // add/update by tanmay das 16-09-26: null when the file is gone, so no page renders a broken image
        if (!is_file(public_path(ltrim($this->avatar, '/')))) return null;
        return asset('public/' . ltrim($this->avatar, '/'));
    }

    /*
    |--------------------------------------------------------------------------
    | Timestamp display (add/update by tanmay das 20-08-26)
    |--------------------------------------------------------------------------
    | Same treatment the property pages give their dates: the stored value is
    | app-timezone wall clock, so it is converted to the timezone of the place
    | the user actually lives and rendered with the zone abbreviation and the
    | location, e.g. "10:02 A.M. Tuesday, July 7, 2026 (EDT), Time in Whitby, ON".
    | There is no timezone column on users, so the province is the only signal
    | available; users outside the province map fall back to the app timezone.
    */

    /** IANA timezone this user's timestamps should be displayed in. */
    public function getDisplayTimezoneAttribute(): string
    {
        return \App\Services\TimezoneService::timezoneForProvince($this->province);
    }

    public function getLastLoginAtDisplayAttribute(): ?string
    {
        return $this->formatInUserTimezone($this->last_login_at);
    }

    public function getCreatedAtDisplayAttribute(): ?string
    {
        // add/update by tanmay das 27-10-26: accounts registered since registration_timezone exists are shown in
        // the zone they registered from; older ones keep their province's zone
        if ($this->created_at && $this->registration_timezone && \App\Services\TimezoneService::isValid($this->registration_timezone)) {
            return \App\Services\TimezoneService::formatLocalDateTime(
                $this->created_at,
                $this->registration_timezone,
                \App\Services\TimezoneService::cityFromTimezone($this->registration_timezone)
            );
        }

        return $this->formatInUserTimezone($this->created_at);
    }

    public function getUpdatedAtDisplayAttribute(): ?string
    {
        return $this->formatInUserTimezone($this->updated_at);
    }

    /** add/update by tanmay das 28-10-26: same formatting, for other models' timestamps about this user. */
    public function formatInOwnTimezone(?\Carbon\Carbon $dt): ?string
    {
        return $this->formatInUserTimezone($dt);
    }

    /**
     * "City, PR" when we know both, otherwise whatever the timezone itself
     * can tell us (e.g. "America/Toronto" -> "Toronto").
     */
    private function formatInUserTimezone(?\Carbon\Carbon $dt): ?string
    {
        if (!$dt) {
            return null;
        }

        $tz       = $this->display_timezone;
        $province = \App\Services\TimezoneService::provinceAbbreviation($this->province);
        $label    = trim(($this->city ?: '') . ($province ? ', ' . $province : ''), ', ');

        return \App\Services\TimezoneService::formatLocalDateTime(
            $dt,
            $tz,
            $label !== '' ? $label : \App\Services\TimezoneService::cityFromTimezone($tz)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function properties()
    {
        return $this->hasMany(\App\Models\Property::class);
    }

    public function tenantApplication()
    {
        return $this->hasOne(\App\Models\TenantApplication::class, 'tenant_id');
    }

    public function tenantProfile()
    {
        return $this->hasOne(\App\Models\TenantProfile::class);
    }

    // add/update by tanmay das 30-11-26: Landlord onboarding profile & documents
    public function landlordProfile()
    {
        return $this->hasOne(\App\Models\LandlordProfile::class);
    }

    public function landlordDocuments()
    {
        return $this->hasMany(\App\Models\LandlordDocument::class);
    }

    public function landlordIdProofs()
    {
        return $this->landlordDocuments()->where('category', \App\Models\LandlordDocument::CAT_ID_PROOF)->orderBy('slot');
    }

    public function tenantReferences()
    {
        // add/update by tanmay das 09-10-26: eager-load the relation so its name never costs a query per row
        return $this->hasMany(\App\Models\TenantReference::class)->with('relationship')->orderBy('id');
    }

    public function tenantDocuments()
    {
        return $this->hasMany(\App\Models\TenantDocument::class);
    }

    // add/update by tanmay das 15-09-26: vehicles from the tenant step 1 Screening tab
    public function tenantVehicles()
    {
        return $this->hasMany(\App\Models\TenantVehicle::class)->orderBy('id');
    }

    /** Convenience: only ID proofs */
    public function idProofs()
    {
        return $this->tenantDocuments()->where('category', \App\Models\TenantDocument::CAT_ID_PROOF)->orderBy('slot');
    }

    /** Convenience: Pay Slips (1..3) */
    public function paySlips()
    {
        return $this->tenantDocuments()->where('category', \App\Models\TenantDocument::CAT_PAY_SLIP)->orderBy('slot');
    }

    /** Convenience: Credit Report (single or slot=1) */
    public function creditReport()
    {
        return $this->tenantDocuments()->where('category', \App\Models\TenantDocument::CAT_CREDIT_REPORT);
    }

    /** Convenience: Bank Statements (1..3) */
    public function bankStatements()
    {
        return $this->tenantDocuments()->where('category', \App\Models\TenantDocument::CAT_BANK_STATEMENT)->orderBy('slot');
    }

    public function kycVerification()
    {
        return $this->hasOne(TenantKycVerification::class)->latestOfMany();
    }

    public function kycVerifications()
    {
        return $this->hasMany(TenantKycVerification::class);
    }


public function hasApprovedKyc(): bool
{
    // add/update by tanmay das 30-11-26: both tenants and landlords require approved Didit KYC
    if (!in_array($this->role, ['tenant', 'landlord'], true)) {
        return true; // Non-platform roles don't need KYC
    }
    
    $kyc = $this->kycVerification;
    
    // Log for debugging
    if ($kyc) {
        \Log::info('KYC check for user ' . $this->id, [
            'role' => $this->role,
            'status' => $kyc->status,
            'is_approved' => $kyc->isApproved()
        ]);
    }
    
    return $kyc && $kyc->isApproved();
}

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if ($user->role === 'landlord' && empty($user->landlord_id)) {
                $user->landlord_id = static::nextLandlordId();
            }

            if ($user->role === 'tenant' && empty($user->tenant_id)) {
                $user->tenant_id = static::nextTenantId();
            }
        });
    }

    public static function nextLandlordId(): string
    {
        $date   = now()->format('Ymd');
        $prefix = "ASR-LL-{$date}-";

        return DB::transaction(function () use ($prefix) {
            $max = static::query()
                ->where('role', 'landlord')
                ->whereNotNull('landlord_id')
                ->lockForUpdate()
                ->selectRaw("MAX(CAST(RIGHT(landlord_id, 6) AS UNSIGNED)) as max_seq")
                ->value('max_seq');

            $next = ((int) $max) + 1;
            return $prefix . str_pad((string)$next, 6, '0', STR_PAD_LEFT);
        });
    }

    public static function nextTenantId(): string
    {
        $date   = now()->format('Ymd');
        $prefix = "ASR-TN-{$date}-";

        return DB::transaction(function () use ($prefix) {
            $max = static::query()
                ->where('role', 'tenant')
                ->whereNotNull('tenant_id')
                ->lockForUpdate()
                ->selectRaw("MAX(CAST(RIGHT(tenant_id, 6) AS UNSIGNED)) as max_seq")
                ->value('max_seq');

            $next = ((int) $max) + 1;
            return $prefix . str_pad((string)$next, 6, '0', STR_PAD_LEFT);
        });
    }

    // add/update by tanmay das 30-11-26: date of birth - one rule set for register/details and /profile.
    public const MIN_AGE = 18;

    public static function dateOfBirthMax(): string
    {
        return now()->subYears(self::MIN_AGE)->toDateString();
    }

    public static function dateOfBirthRules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'date_format:Y-m-d',
            'before_or_equal:'.self::dateOfBirthMax(),
            'after_or_equal:1900-01-01',
        ];
    }

    public static function dateOfBirthMessages(): array
    {
        return [
            'date_of_birth.required'        => 'Please enter your date of birth.',
            'date_of_birth.date_format'     => 'Please enter a valid date of birth.',
            'date_of_birth.before_or_equal' => 'You must be at least '.self::MIN_AGE.' years old to register.',
            'date_of_birth.after_or_equal'  => 'Please enter a valid date of birth.',
        ];
    }

    /**
     * Date of birth to show on profiles: the KYC-verified one when there is one (Didit ID scan, or the
     * landlord profile copy of it), otherwise what the user entered at registration.
     * ['date' => ?Carbon, 'verified' => bool, 'entered' => ?Carbon, 'mismatch' => bool]
     */
    public function dateOfBirthInfo($kyc = null, $landlordProfile = null): array
    {
        $kyc = $kyc ?? $this->kycVerification;
        $verified = null;
        if ($kyc && method_exists($kyc, 'isApproved') && $kyc->isApproved() && $kyc->id_date_of_birth) {
            $verified = $kyc->id_date_of_birth;
        } elseif ($landlordProfile && $landlordProfile->date_of_birth) {
            $verified = $landlordProfile->date_of_birth;
        }
        $entered = $this->date_of_birth;

        return [
            'date'     => $verified ?: $entered,
            'verified' => (bool) $verified,
            'entered'  => $entered,
            'mismatch' => $verified && $entered && $verified->toDateString() !== $entered->toDateString(),
        ];
    }
}

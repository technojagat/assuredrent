<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Property extends Model
{
    protected $fillable = [
        'user_id',
        'property_identifier',
        'property_title',
        'property_description',
        'available_from',
        // add/update by tanmay das 18-07-26
        'submission_timezone',
        'available_timezone',
        'no_of_bedrooms',
        'no_of_washrooms',
        'parking_type',
        'pet_friendly',
        'smoking_vaping',
        'wifi_included',
        'utilities_type',
        'washing_machine',
        'separate_entrance',
        'house_type',
        'basement_type',
        'property_type',
        'property_country', 
        'property_state',   
        'property_city',    
        'property_pin',
        'property_address',
        'property_price',
        'property_status',
        'agreement_file_path',
        'agreement_original_name',
        'property_tax_file_path',     // add/update by tanmay das 06-11-26
        'property_tax_original_name',
        'reject_reason',
        'created_ip',           
        'created_user_agent',
    ];

    // add/update by tanmay das 18-07-26: available_from cast changed from 'date' to 'datetime'
    protected $casts = [
        'available_from' => 'datetime',
        'show_on_home'   => 'boolean', // add/update by tanmay das 01-11-26
    ];

    /**
     * add/update by tanmay das 18-07-26
     */
    public function getAvailableFromDisplayAttribute(): ?string
    {
        if (!$this->available_from) {
            return null;
        }

        $tz = $this->available_timezone ?: \App\Services\TimezoneService::timezoneForProvince($this->property_state);
        $province = \App\Services\TimezoneService::provinceAbbreviation($this->property_state);

        $label = trim(($this->property_city ?: '') . ($province ? ', ' . $province : ''), ', ');

        return \App\Services\TimezoneService::formatLocalDateTime($this->available_from, $tz, $label ?: null);
    }

    /**
     * add/update by tanmay das 18-07-26
     */
    public function getCreatedAtDisplayAttribute(): ?string
    {
        if (!$this->created_at) {
            return null;
        }

        $tz = $this->submission_timezone ?: config('app.timezone');

        return \App\Services\TimezoneService::formatLocalDateTime($this->created_at, $tz, \App\Services\TimezoneService::cityFromTimezone($tz));
    }

    /* ---------------------------
     | Relationships
     |---------------------------- */
    public function images()
    {
        // add/update by tanmay das 07-10-26: cover image first, so images->first() is the cover everywhere
        return $this->hasMany(PropertyImage::class)->orderByDesc('is_cover')->orderBy('id');
    }

    /**
     * add/update by tanmay das 07-10-26: make $imageId the only cover image of this property.
     * Ignores an id that isn't one of this property's images. Returns whether it was applied.
     */
    public function setCoverImage(?int $imageId): bool
    {
        if (!$imageId || !$this->images()->whereKey($imageId)->exists()) {
            return false;
        }
        $this->images()->where('id', '!=', $imageId)->update(['is_cover' => false]);
        $this->images()->whereKey($imageId)->update(['is_cover' => true]);
        $this->unsetRelation('images');

        return true;
    }

    /** add/update by tanmay das 07-10-26: guarantee exactly one cover (first image) if none is set. */
    public function ensureCoverImage(): void
    {
        $covers = $this->images()->where('is_cover', true)->pluck('id');
        if ($covers->count() === 1) {
            return;
        }
        $keep = $covers->first() ?? $this->images()->reorder()->orderBy('id')->value('id');
        if ($keep) {
            $this->setCoverImage($keep);
        }
    }

    public function landlord()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }


    public function getAgreementUrlAttribute()
    {
        if ($this->agreement_file_path) {
            return asset('public/' . $this->agreement_file_path);
        }
        return null;
    }

    /** add/update by tanmay das 24-10-26: true only when the agreement file is really on the server */
    public function getAgreementFileExistsAttribute(): bool
    {
        return \App\Support\StoredFile::exists($this->agreement_file_path);
    }


    /** add/update by tanmay das 06-11-26: the property tax document uploaded with the property (PDF) */
    public function getPropertyTaxUrlAttribute(): ?string
    {
        return $this->property_tax_file_path ? asset('public/' . $this->property_tax_file_path) : null;
    }

    public function getPropertyTaxFileExistsAttribute(): bool
    {
        return \App\Support\StoredFile::exists($this->property_tax_file_path);
    }

    public function hasAgreement()
    {
        return !empty($this->agreement_file_path);
    }

    public function tenantApplications()
    {
        return $this->hasMany(\App\Models\TenantApplication::class, 'property_id');
    }

    public function engagements()
    {
        return $this->hasMany(\App\Models\PropertyEngagement::class);
    }

    public function applications()
    {
        return $this->hasMany(\App\Models\TenantApplication::class, 'property_id');
    }

    // add/update by tanmay das 01-08-26
    public function requiredDocumentAcknowledgments()
    {
        return $this->morphMany(RequiredDocumentAcknowledgment::class, 'acknowledgable');
    }

    /* ---------------------------
     | Model Events
     |---------------------------- */
    protected static function booted()
    {
        static::deleting(function (Property $property) {
            foreach ($property->images as $img) {
                $path = (string) $img->image_path;
                if ($path !== '' && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                } else {
                    $full = public_path(ltrim($path, '/'));
                    if (is_file($full)) {
                        @unlink($full);
                    }
                }
            }
            $property->images()->delete();
        });
    }

    public static function idPrefixForDate(\DateTimeInterface $date): string
    {
        return 'ASR-' . $date->format('dmy') . '-';
    }

    public function ensureIdentifier(): void
    {
        if (!empty($this->property_identifier)) {
            return;
        }

        DB::transaction(function () {
            $fresh = $this->newQuery()
                ->whereKey($this->getKey())
                ->lockForUpdate()
                ->first();

            if (!empty($fresh->property_identifier)) {
                $this->property_identifier = $fresh->property_identifier;
                return;
            }

            $prefix = self::idPrefixForDate(now());
            $max = self::query()
                ->whereNotNull('property_identifier')
                ->lockForUpdate()
                ->selectRaw("MAX(CAST(RIGHT(property_identifier, 6) AS UNSIGNED)) as max_seq")
                ->value('max_seq');

            $next   = ((int)$max) + 1;
            $serial = str_pad((string)$next, 6, '0', STR_PAD_LEFT);
            $id     = $prefix . $serial;

            $fresh->property_identifier = $id;
            $fresh->save();

            $this->property_identifier = $id;
        });
    }
}

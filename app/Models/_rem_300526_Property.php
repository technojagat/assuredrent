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
        'reject_reason',
        'created_ip',           
        'created_user_agent',
    ];

    protected $casts = [
        'available_from' => 'date',
    ];

    /* ---------------------------
     | Relationships
     |---------------------------- */
    public function images()
    {
        return $this->hasMany(PropertyImage::class);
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

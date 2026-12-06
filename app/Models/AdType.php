<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// add/update by tanmay das 05-11-26: rows of this table fill the Ad Type dropdown on admin/ads
class AdType extends Model
{
    public const PLACEMENT_SLIDER = 'slider';
    public const PLACEMENT_LOGO_STRIP = 'logo_strip';

    protected $fillable = ['name', 'placement', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function ads()
    {
        return $this->hasMany(Ad::class);
    }

    // Active types in dropdown order, plus an ad's own type so editing it never silently changes it
    public static function options(?int $currentId = null)
    {
        return static::where('is_active', true)
            ->when($currentId, fn ($q) => $q->orWhere('id', $currentId))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function isLogoStrip(): bool
    {
        return $this->placement === self::PLACEMENT_LOGO_STRIP;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sponsor extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'sponsor_address', 
        'country',
        'province',
        'city',
        'house_no',        
        'street_name',     
        'postal_code',
        'business_name',
        'communication_mobile',
        'business_mobile',
        'personal_mobile',
        'business_email',
        'communication_email',
        'remarks',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function ads()
    {
        return $this->hasMany(Ad::class);
    }

    public function getActiveAdsAttribute()
    {
        return $this->ads()->where('status', 'active')->where('from_date', '<=', now())->where('to_date', '>=', now())->get();
    }
    
    // Accessor for full address
    public function getFullAddressAttribute()
    {
        $parts = [];
        if ($this->house_no) $parts[] = $this->house_no;
        if ($this->street_name) $parts[] = $this->street_name;
        if ($this->city) $parts[] = $this->city;
        if ($this->province) $parts[] = $this->province;
        if ($this->postal_code) $parts[] = $this->postal_code;
        if ($this->country) $parts[] = $this->country;
        
        return implode(', ', $parts);
    }
}
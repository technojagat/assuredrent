<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandlordRating extends Model
{
    protected $fillable = [
        'tenant_id','landlord_id','property_id','tenant_application_id',
        'rating','comment','rated_at'
    ];

    protected $dates = ['rated_at'];

    public function tenant(){ return $this->belongsTo(User::class, 'tenant_id'); }
    public function landlord(){ return $this->belongsTo(User::class, 'landlord_id'); }
    public function property(){ return $this->belongsTo(Property::class, 'property_id'); }
    public function application(){ return $this->belongsTo(TenantApplication::class, 'tenant_application_id'); }
}

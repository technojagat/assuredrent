<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantRating extends Model
{
    protected $fillable = [
        'tenant_id','landlord_id','property_id','tenant_application_id',
        'rating','comment','rated_at',
    ];

    public function tenant()   { return $this->belongsTo(\App\Models\User::class, 'tenant_id'); }
    public function landlord() { return $this->belongsTo(\App\Models\User::class, 'landlord_id'); }
    public function property() { return $this->belongsTo(\App\Models\Property::class, 'property_id'); }
    public function application() { return $this->belongsTo(\App\Models\TenantApplication::class, 'tenant_application_id'); }
}

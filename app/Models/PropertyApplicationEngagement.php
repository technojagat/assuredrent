<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyApplicationEngagement extends Model
{
    protected $fillable = ['property_id','tenant_application_id','viewed_at'];
    protected $casts = ['viewed_at' => 'datetime'];
}

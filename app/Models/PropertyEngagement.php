<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyEngagement extends Model
{
    protected $fillable = ['property_id','user_id','num_of_clicks','unique_clicks'];
}

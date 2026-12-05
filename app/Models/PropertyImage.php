<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyImage extends Model
{
	protected $fillable = [
	    'property_id',
	    'image_path',
	    'description',
	    'is_cover', // add/update by tanmay das 07-10-26
	];

	protected $casts = ['is_cover' => 'boolean'];

    public function property()
	{
	    return $this->belongsTo(Property::class);
	}

}

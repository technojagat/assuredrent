<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $fillable = [
        'title', 'description', 'link_url', 'image_path', 'display_order', // link_url: add/update by tanmay das 01-11-26
        'show_on_home', // add/update by tanmay das 15-11-26
    ];

    protected $casts = ['show_on_home' => 'boolean'];
}

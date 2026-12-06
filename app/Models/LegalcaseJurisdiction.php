<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalcaseJurisdiction extends Model
{

    protected $table = 'legalcase_jurisdiction';


    protected $guarded = [];


    protected $casts = [
        'databaseId' => 'array',
    ];


    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $fillable = ['key','value','is_secret'];
    protected $casts = ['is_secret' => 'boolean'];

    public function setValueAttribute($val) {
        $raw = is_null($val) ? '' : (string)$val;
        $this->attributes['value'] = $this->is_secret ? Crypt::encryptString($raw) : $raw;
    }
    public function getValueAttribute($val) {
        if ($this->is_secret && $val !== null && $val !== '') {
            try { return Crypt::decryptString($val); } catch (\Throwable $e) { return null; }
        }
        return $val;
    }
}

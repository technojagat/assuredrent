<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * add/update by tanmay das 19-10-26: a system role for the admin panel. users.role holds `name`.
 * "admin" is the locked Super Admin, which is always allowed everything (App\Support\AdminAccess).
 */
class Role extends Model
{
    protected $fillable = ['name', 'display_name', 'description', 'is_locked'];

    protected $casts = ['is_locked' => 'boolean'];

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'permission_role');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'role', 'name');
    }
}

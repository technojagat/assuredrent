<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** add/update by tanmay das 19-10-26: one named admin route a role can be allowed to open (see App\Support\AdminAccess). */
class Permission extends Model
{
    protected $fillable = ['route_name', 'menu', 'label', 'sort'];

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'permission_role');
    }
}

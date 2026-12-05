<?php 

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantReference extends Model
{
    protected $fillable = [
        'user_id',
        'name', 'email', 'phone', 'relation', 'address',
        // add/update by tanmay das 09-10-26: id from the admin-managed relationships table
        'relation_id',
        'years_known',
        'house_no', 'street', 'postal_code', 'country', 'province', 'city',
        'reference_file',
    ];

    public function application()
    {
        return $this->belongsTo(TenantApplication::class);
    }

    // add/update by tanmay das 09-10-26: replaces the old hardcoded RELATIONS list
    public function relationship()
    {
        return $this->belongsTo(Relationship::class, 'relation_id');
    }

    /** Name to display: the linked relation, else the legacy free-text value. */
    public function getRelationNameAttribute(): ?string
    {
        return $this->relationship?->name ?? ($this->attributes['relation'] ?? null);
    }

    public function user() 
    { 
        return $this->belongsTo(\App\Models\User::class); 
    }
}
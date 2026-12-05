<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// add/update by tanmay das 07-07-26
class BackgroundCheckDocument extends Model
{
    protected $fillable = [
        'application_id',
        'tenant_id',
        'landlord_id',
        'property_id',
        'file_path',
        'original_name',
        'file_type',
    ];

    public function application() { return $this->belongsTo(TenantApplication::class, 'application_id'); }
    public function tenant()      { return $this->belongsTo(User::class, 'tenant_id'); }
    public function landlord()    { return $this->belongsTo(User::class, 'landlord_id'); }
    public function property()    { return $this->belongsTo(Property::class, 'property_id'); }

    /**
     * Public URL for the stored document (relative path stored under public/).
     */
    public function getUrlAttribute(): ?string
    {
        if (!$this->file_path) return null;
        return asset('public/'.$this->file_path);
    }

    /** add/update by tanmay das 24-10-26: true only when the file is really on the server */
    public function getFileExistsAttribute(): bool
    {
        return \App\Support\StoredFile::exists($this->file_path);
    }
}

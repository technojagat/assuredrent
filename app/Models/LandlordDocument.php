<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// add/update by tanmay das 30-11-26: Landlord onboarding documents (Government ID proofs)
class LandlordDocument extends Model
{
    public const CAT_ID_PROOF = 'ID_PROOF';

    public const VALID_ID_TYPES = [
        'PASSPORT',
        'NATIONAL ID',
        'DRIVING LICENCE',
        'OTHERS ID',
    ];

    protected $fillable = [
        'user_id',
        'category',
        'slot',
        'doc_name',
        'file_path',
        'uploaded_at',
    ];

    protected $casts = [
        'slot'        => 'integer',
        'uploaded_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function labelFor(?string $category, ?int $slot = null): ?string
    {
        return match ($category) {
            self::CAT_ID_PROOF => $slot ? "ID Proof {$slot}" : 'ID Proof',
            default            => null,
        };
    }

    public function getDisplayLabelAttribute(): string
    {
        return static::labelFor($this->category, $this->slot)
            ?: ($this->doc_name ?: 'Document ' . ($this->slot ?? ''));
    }

    public function getUrlAttribute(): ?string
    {
        if (!$this->file_path) {
            return null;
        }
        return asset('public/' . ltrim($this->file_path, '/'));
    }

    public function getFileExistsAttribute(): bool
    {
        return \App\Support\StoredFile::exists($this->file_path);
    }
}

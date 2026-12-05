<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class TenantDocument extends Model
{
    protected $fillable = [
        'user_id', 'category', 'slot', 'file_path', 'doc_date', 'doc_name',
        'uploaded_at', 'verified_at', 'rejected_at', 'reject_reason',
    ];

    protected $casts = [
        'slot'        => 'integer',
        'doc_date'    => 'date',
        'uploaded_at' => 'datetime',
        'verified_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    // Categories
    public const CAT_ID_PROOF       = 'ID_PROOF';
    public const CAT_PAY_SLIP       = 'PAY_SLIP';
    public const CAT_CREDIT_REPORT  = 'CREDIT_REPORT';
    public const CAT_BANK_STATEMENT = 'BANK_STATEMENT';

    public const CATEGORIES = [
        self::CAT_ID_PROOF,
        self::CAT_PAY_SLIP,
        self::CAT_CREDIT_REPORT,
        self::CAT_BANK_STATEMENT,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * add/update by tanmay das 01-09-26
     * The label a document is shown under — the same wording as the upload tile the tenant
     * filled in on the wizard's step 3 (`tenant/partials/documents-form`). That form and every
     * read-only list now render from here, so the wording cannot drift between where a document
     * is uploaded and where it is listed afterwards.
     *
     * Returns null for a category/slot combination that has no configured label, so the caller
     * can keep its own fallback (`doc_name`, then "Document {slot}").
     */
    public static function labelFor(?string $category, ?int $slot = null): ?string
    {
        return match ($category) {
            self::CAT_ID_PROOF => $slot ? "ID Proof {$slot}" : null,

            self::CAT_PAY_SLIP => [
                1 => 'Latest Pay Stub',
                2 => 'Second Most Recent Pay Stub',
                3 => 'Third Most Recent Pay Stub',
            ][$slot] ?? null,

            // Stored with a null slot (single-document category).
            self::CAT_CREDIT_REPORT => 'Credit Report',

            self::CAT_BANK_STATEMENT => [
                1 => "Current Month's Bank Statement",
                2 => "Previous Month's Bank Statement",
                3 => 'Two Months Ago Bank Statement',
            ][$slot] ?? null,

            default => null,
        };
    }

    /** The configured label for this row, falling back the way the lists already did. */
    public function getDisplayLabelAttribute(): string
    {
        return static::labelFor($this->category, $this->slot)
            ?: ($this->doc_name ?: 'Document '.($this->slot ?? ''));
    }

    /** Limit to a category. */
    public function scopeCategory(Builder $q, string $category): Builder
    {
        return $q->where('category', $category);
    }

    /** Limit to a specific slot (1..N), null allowed for single-doc categories. */
    public function scopeSlot(Builder $q, ?int $slot): Builder
    {
        return $slot === null ? $q->whereNull('slot') : $q->where('slot', $slot);
    }

    /** Uploaded within the last N days. */
    public function scopeFreshWithinDays(Builder $q, int $days = 30): Builder
    {
        return $q->where('uploaded_at', '>=', now()->subDays($days));
    }

    /** Latest doc for a category (optionally a specific slot). */
    public static function latestFor(int $userId, string $category, ?int $slot = null): ?self
    {
        $q = static::query()
            ->where('user_id', $userId)
            ->where('category', $category);

        $slot === null ? $q->whereNull('slot') : $q->where('slot', $slot);

        return $q->orderByDesc('uploaded_at')->first();
    }

    /** Check if N slots exist AND all are fresh within given days. */
    public static function hasFreshSlots(int $userId, string $category, array $slots, int $days = 30): bool
    {
        $freshCount = static::query()
            ->where('user_id', $userId)
            ->where('category', $category)
            ->whereIn('slot', $slots)
            ->freshWithinDays($days)
            ->count();

        return $freshCount === count($slots);
    }

    /**
     * Public URL for the stored document.
     * We store a RELATIVE path in file_path (e.g., "upload/tenants/..../file.pdf"),
     * so asset($this->file_path) will generate a full URL.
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

    /**
     * Save/replace a tenant document using native move() to public/upload/...
     * Stores a RELATIVE path in file_path (good for asset()).
     */
    public function upsertTenantDocument(int $userId, string $category, ?int $slot, UploadedFile $file): self
    {
        // Destination under public/
        $slotSuffix  = $slot ? "slot-{$slot}" : 'slot-single';
        $relativeDir = "upload/tenants/{$userId}/{$category}/{$slotSuffix}";
        static::ensurePublicDir($relativeDir);

        // Generate a safe unique filename and move
        [$filename] = static::buildPublicUploadName($file, strtolower($category));
        $file->move(public_path($relativeDir), $filename);

        $relativePath = $relativeDir . '/' . $filename;

        return static::updateOrCreate(
            ['user_id' => $userId, 'category' => $category, 'slot' => $slot],
            ['file_path' => $relativePath, 'uploaded_at' => now()]
        );
    }

    /* --------------------------- Internal helpers --------------------------- */

    /** Ensure a folder under public/ exists. */
    protected static function ensurePublicDir(string $relative): string
    {
        $dir = public_path(trim($relative, '/'));
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /** Build a safe, unique filename; returns [$filename, $ext]. */
    protected static function buildPublicUploadName(UploadedFile $file, string $prefix = 'tenant-doc'): array
    {
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext      = strtolower($file->getClientOriginalExtension());
        $base     = Str::limit(Str::slug($original, '-'), 80, '');
        $stamp    = now()->format('YmdHis');
        $rand     = Str::random(6);
        $filename = "{$prefix}_{$stamp}_{$base}_{$rand}.{$ext}";
        return [$filename, $ext];
    }
}

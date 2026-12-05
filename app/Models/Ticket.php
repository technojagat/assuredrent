<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Ticket extends Model
{
    protected $fillable = [
        'ticket_number',
        'user_id',
        'user_role',
        'issue_type',
        'description',
        'document_path',
        'status',
        'admin_reply',
        'replied_by',
        'replied_at',
    ];

    protected $casts = [
        'replied_at' => 'datetime',
    ];

    // Auto-generate ticket number on creation
    protected static function booted()
    {
        static::creating(function ($model) {
            $model->ticket_number = self::generateTicketNumber();
        });
    }

    public static function generateTicketNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = "ASR-TKT-{$date}-";

        return DB::transaction(function () use ($prefix) {
            $max = self::query()
                ->whereNotNull('ticket_number')
                ->lockForUpdate()
                ->selectRaw("MAX(CAST(RIGHT(ticket_number, 6) AS UNSIGNED)) as max_seq")
                ->value('max_seq');

            $next = ((int) $max) + 1;
            return $prefix . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        });
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function repliedBy()
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    // Scopes
    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeClosed($query)
    {
        return $query->where('status', 'closed');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // Helper methods
    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public function close(string $adminReply, int $adminId): void
    {
        $this->update([
            'status' => 'closed',
            'admin_reply' => $adminReply,
            'replied_by' => $adminId,
            'replied_at' => now(),
        ]);
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandlordComplaint extends Model
{
    protected $fillable = [
        'complaint_id',
        'tenant_id',
        'landlord_id',
        'property_id',
        'tenant_application_id',
        'document_path',
        'remark',
        'complaint_date',
        'status',
        'reject_reason', // add/update by tanmay das 19-10-26: admin reject() wrote it via update(), which dropped it silently
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            $date   = now()->format('Ymd');            // keep date in the prefix
            $prefix = "ASR-CMPL-{$date}-";

            $nextId = \DB::transaction(function () use ($prefix) {
                // Global max across ALL complaint_ids, ignoring date
                $max = self::query()
                    ->whereNotNull('complaint_id')
                    ->lockForUpdate()
                    ->selectRaw("MAX(CAST(RIGHT(complaint_id, 6) AS UNSIGNED)) as max_seq")
                    ->value('max_seq');

                $next = ((int)$max) + 1;

                return $prefix . str_pad((string)$next, 6, '0', STR_PAD_LEFT);
            });

            $model->complaint_id = $nextId;
        });
    }



    // relationships (if not already defined)
    public function tenant() { return $this->belongsTo(User::class, 'tenant_id'); }
    public function landlord() { return $this->belongsTo(User::class, 'landlord_id'); }
    public function property() { return $this->belongsTo(Property::class); }
    public function application() { return $this->belongsTo(TenantApplication::class, 'tenant_application_id'); }
}

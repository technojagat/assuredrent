<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// add/update by tanmay das 11-12-26: one row per Credibled webhook delivery (see CredibledWebhookController)
class CredibledWebhookEvent extends Model
{
    protected $fillable = [
        'check_uuid',
        'data_type',
        'application_status',
        'signature_valid',
        'signature_mode',
        'payload',
        'headers',
        'source_ip',
        'processed_at',
    ];

    protected $casts = [
        'signature_valid' => 'boolean',
        'headers'         => 'array',
        'processed_at'    => 'datetime',
    ];

    /**
     * Decoded payload; the column keeps the exact raw body so the signature can be re-checked later.
     */
    public function payloadData(): ?array
    {
        $data = json_decode((string) $this->payload, true);

        return is_array($data) ? $data : null;
    }

    public function scopeUnprocessed($query)
    {
        return $query->whereNull('processed_at');
    }
}

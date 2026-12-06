<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * add/update by tanmay das 06-10-26: record of one "Finalize Tenant" email -- what the tenant was sent
 * (dates, agreement number, and stored copies of the agreement and move-in inspection form).
 */
class TenantAgreementSend extends Model
{
    protected $fillable = [
        'tenant_application_id', 'sent_by', 'sent_to', 'agreement_id',
        'in_person_meeting_date', 'final_move_on_date', 'agreement_sign_by',
        'agreement_file', 'agreement_original_name', 'inspection_file', 'inspection_original_name',
        'status', 'sent_at',
    ];

    protected $casts = [
        'in_person_meeting_date' => 'date',
        'final_move_on_date'     => 'date',
        'agreement_sign_by'      => 'date',
        'sent_at'                => 'datetime',
    ];

    public function application() { return $this->belongsTo(TenantApplication::class, 'tenant_application_id'); }
    public function sender()      { return $this->belongsTo(User::class, 'sent_by'); }
}

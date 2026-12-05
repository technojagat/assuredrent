<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantApplication extends Model
{
    protected $fillable = [
        'tenant_id','property_id',
        'id_proof_1','id_proof_2',
        'orea_410_form','orea_400_form',
        'pay_slip_1','pay_slip_2','pay_slip_3',
        'credit_report',
        'bank_statement_1','bank_statement_2','bank_statement_3',
        'requested_move_in','remarks',
        'status','final_move_on_date','agreement_id','agreement_date','submitted_at', 'application_id',
         'total_occupants', 'adults', 'minors', 'has_pets', 'pet_types',

            
    ];

    protected $casts = [
        'requested_move_in' => 'date',
        'final_move_on_date'=> 'date',
        'agreement_date'    => 'date',
        'submitted_at'      => 'datetime',
        'tenant_accepted_at'=> 'datetime',
        'tenant_requested_edit_at' => 'datetime',
        'landlord_verified_at' => 'datetime',  
    ];

    public function tenant()  { return $this->belongsTo(User::class, 'tenant_id'); }
    public function property(){ return $this->belongsTo(Property::class, 'property_id'); }
    public function tenantRating()   { return $this->hasOne(\App\Models\TenantRating::class, 'tenant_application_id'); }
    public function tenantComplaint(){ return $this->hasOne(\App\Models\TenantComplaint::class, 'tenant_application_id'); }
    
    public function incomeVerification()
    {
        return $this->hasOne(IncomeVerification::class, 'application_id');
    }

    public function communications()
    {
        return $this->hasMany(\App\Models\PropertyCommunication::class, 'tenant_application_id');
    }
}

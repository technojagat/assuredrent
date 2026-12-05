<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyCommunication extends Model
{
    public $timestamps = false; // single created_at per spec
    protected $casts = [
	    'created_at'        => 'datetime',
	    'email_sent_at'     => 'datetime',
	    'final_move_on_date'=> 'date',
	    'agreement_date'    => 'date',
	    'proposed_move_in'  => 'date',
	];
    protected $table = 'property_communication';
    protected $fillable = [
    	'property_id',
    	'tenant_application_id',
    	'sender_role',
    	'email_sent_at',
    	'email_message_id',
    	'final_move_on_date',
    	'agreement_date',
    	'proposed_move_in',
    	'remarks',
    	'created_at'
    ];
}

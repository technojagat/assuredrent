<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Ad extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sponsor_id',
        'ad_type_id', // add/update by tanmay das 05-11-26
        'link_url',
        'title',
        'description',
        'image_path',
        'amount',
        'invoice_no',
        'display_order',
        'from_date',
        'to_date',
        'note',
        'remarks',
        'status',
        'show_on_home', // add/update by tanmay das 15-11-26
    ];

    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
        'amount' => 'decimal:2',
        'show_on_home' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // add/update by tanmay das 05-11-26
    public function adType()
    {
        return $this->belongsTo(AdType::class);
    }

    public function sponsor()
    {
        return $this->belongsTo(Sponsor::class);
    }

    // Check if ad is currently active
    public function getIsActiveAttribute()
    {
        $today = Carbon::today();
        return $this->status === 'active' && 
               $this->from_date <= $today && 
               $this->to_date >= $today;
    }

    // Check if ad is expired
    public function getIsExpiredAttribute()
    {
        return $this->to_date < Carbon::today();
    }

    // Update status based on dates
    public function updateStatus()
    {
        $today = Carbon::today();
        
        if ($this->to_date < $today && $this->status !== 'expired') {
            $this->update(['status' => 'expired']);
        } elseif ($this->status === 'expired' && $this->to_date >= $today) {
            $this->update(['status' => 'active']);
        }
    }
}
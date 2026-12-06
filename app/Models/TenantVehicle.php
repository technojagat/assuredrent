<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// add/update by tanmay das 15-09-26: a vehicle listed on the tenant step 1 Screening tab
// ("Do you have a vehicle?" -> Yes). A tenant can have several; the form's SRL No. is the row position.
class TenantVehicle extends Model
{
    protected $fillable = [
        'user_id',
        'make',
        'model',
        'year',
        'license_plate',
    ];

    protected $casts = [
        'year' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

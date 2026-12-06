<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// add/update by tanmay das 28-07-26
// Read-only lookup model over the canada_tax_rates table (province -> GST/HST/PST-QST-RST %).
class CanadaTaxRate extends Model
{
    // add/update by tanmay das 28-07-26: no created_at/updated_at columns on this reference table
    public $timestamps = false;

    // add/update by tanmay das 28-07-26: reference data, never written to from the app
    protected $guarded = ['*'];
}

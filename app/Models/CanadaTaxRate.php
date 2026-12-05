<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// add/update by tanmay das 28-07-26
// Read-only lookup model over the canada_tax_rates table (province -> GST/HST/QST/PST/RST %).
class CanadaTaxRate extends Model
{
    // add/update by tanmay das 28-07-26: no created_at/updated_at columns on this reference table
    public $timestamps = false;

    // add/update by tanmay das 28-07-26: reference data, never written to from the app
    protected $guarded = ['*'];

    // add/update by tanmay das 29-07-26: schema moved from a single free-text pst_qst_rst column
    // to discrete decimal columns (hst, gst, qst, pst, rst) -- cast to float so callers get plain
    // numbers (e.g. 13.0) instead of Eloquent's default decimal-as-string ("13.00").
    protected $casts = [
        'hst' => 'float',
        'gst' => 'float',
        'qst' => 'float',
        'pst' => 'float',
        'rst' => 'float',
    ];
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// add/update by tanmay das 28-07-26, updated 29-07-26
// Source of truth (schema + seed rows) for provincial GST/HST/QST/PST/RST rates,
// mirrors DB/canada_tax_rates.sql. Used by App\Services\CanadaTaxService to
// calculate the background-check invoice tax breakdown per rental property province.
return new class extends Migration
{
    public function up(): void
    {
        // add/update by tanmay das 28-07-26: guarded because this table was already
        // created manually (via the SQL dump) on the live DB before this migration existed.
        if (Schema::hasTable('canada_tax_rates')) {
            return;
        }

        // add/update by tanmay das 29-07-26: schema updated to discrete decimal columns
        // (hst, gst, qst, pst, rst) -- replaces the earlier single free-text pst_qst_rst
        // column, matching what canada_tax_rates.sql now actually defines.
        Schema::create('canada_tax_rates', function (Blueprint $table) {
            $table->id();
            $table->string('province_territory', 100);
            $table->string('code', 5);
            $table->decimal('hst', 5, 2)->default(0);
            $table->decimal('gst', 5, 2)->default(0);
            $table->decimal('qst', 5, 3)->default(0);
            $table->decimal('pst', 5, 2)->default(0);
            $table->decimal('rst', 5, 2)->default(0);
        });

        // add/update by tanmay das 29-07-26: seed with the CRA rate table rows, as plain
        // percentage numbers per tax type (e.g. 13.00 means 13%), matching canada_tax_rates.sql.
        DB::table('canada_tax_rates')->insert([
            ['province_territory' => 'Alberta',                   'code' => 'AB', 'hst' => 0,  'gst' => 5, 'qst' => 0,     'pst' => 0, 'rst' => 0],
            ['province_territory' => 'British Columbia',          'code' => 'BC', 'hst' => 0,  'gst' => 5, 'qst' => 0,     'pst' => 7, 'rst' => 0],
            ['province_territory' => 'Manitoba',                  'code' => 'MB', 'hst' => 0,  'gst' => 5, 'qst' => 0,     'pst' => 0, 'rst' => 7],
            ['province_territory' => 'New Brunswick',             'code' => 'NB', 'hst' => 15, 'gst' => 0, 'qst' => 0,     'pst' => 0, 'rst' => 0],
            ['province_territory' => 'Newfoundland and Labrador', 'code' => 'NL', 'hst' => 15, 'gst' => 0, 'qst' => 0,     'pst' => 0, 'rst' => 0],
            ['province_territory' => 'Nova Scotia',               'code' => 'NS', 'hst' => 14, 'gst' => 0, 'qst' => 0,     'pst' => 0, 'rst' => 0],
            ['province_territory' => 'Ontario',                   'code' => 'ON', 'hst' => 13, 'gst' => 0, 'qst' => 0,     'pst' => 0, 'rst' => 0],
            ['province_territory' => 'Prince Edward Island',      'code' => 'PE', 'hst' => 15, 'gst' => 0, 'qst' => 0,     'pst' => 0, 'rst' => 0],
            ['province_territory' => 'Quebec',                    'code' => 'QC', 'hst' => 0,  'gst' => 5, 'qst' => 9.975, 'pst' => 0, 'rst' => 0],
            ['province_territory' => 'Saskatchewan',              'code' => 'SK', 'hst' => 0,  'gst' => 5, 'qst' => 0,     'pst' => 6, 'rst' => 0],
            ['province_territory' => 'Yukon',                     'code' => 'YT', 'hst' => 0,  'gst' => 5, 'qst' => 0,     'pst' => 0, 'rst' => 0],
            ['province_territory' => 'Northwest Territories',     'code' => 'NT', 'hst' => 0,  'gst' => 5, 'qst' => 0,     'pst' => 0, 'rst' => 0],
            ['province_territory' => 'Nunavut',                   'code' => 'NU', 'hst' => 0,  'gst' => 5, 'qst' => 0,     'pst' => 0, 'rst' => 0],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('canada_tax_rates');
    }
};

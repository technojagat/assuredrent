<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 17-08-26
 *
 * Holds the blank provincial tenancy-lease form templates an admin uploads on the "Leasing Forms"
 * tab of Acknowledgement Details -- ONE FILE PER FORM SLOT, mirroring the existing
 * lease_form_1_label / lease_form_2_label pair.
 *
 * The values are PUBLIC-RELATIVE paths (e.g. `leasing_forms/Alberta-AREA(ALBERTA).pdf`), served
 * straight out of public/ -- these are blank government/board forms, not tenant PII.
 *
 * `provinces` is reference data that came from the SQL dump (no create migration, no timestamps),
 * so this is purely additive and each column is hasColumn-guarded in both directions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provinces', function (Blueprint $table) {
            if (! Schema::hasColumn('provinces', 'lease_form_1_file')) {
                $table->string('lease_form_1_file', 191)->nullable()->after('lease_form_2_label');
            }
        });

        Schema::table('provinces', function (Blueprint $table) {
            if (! Schema::hasColumn('provinces', 'lease_form_2_file')) {
                $table->string('lease_form_2_file', 191)->nullable()->after('lease_form_1_file');
            }
        });
    }

    public function down(): void
    {
        Schema::table('provinces', function (Blueprint $table) {
            foreach (['lease_form_2_file', 'lease_form_1_file'] as $column) {
                if (Schema::hasColumn('provinces', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 15-09-26: tenant step 1 asks "Do you currently live in a rented property?".
//   Yes -> Landlord Information is collected (as before).
//   No  -> how long the tenant has been living in Canada (+ an optional 100-char remark) instead.
// lives_in_rented_property stays NULL on profiles saved before the question existed.
//
// current_landlord_country_id / _province_id / _city_id were NOT NULL (the other four landlord columns
// already allowed NULL), so a "No" answer couldn't be saved. They're made nullable with a raw MODIFY -
// tenant_profiles came from the SQL dump, and a Blueprint ->change() would rebuild the column from this
// migration's own definition rather than keep the existing one.
return new class extends Migration
{
    private array $landlordLocationColumns = [
        'current_landlord_country_id',
        'current_landlord_province_id',
        'current_landlord_city_id',
    ];

    public function up(): void
    {
        foreach ($this->landlordLocationColumns as $column) {
            DB::statement("ALTER TABLE `tenant_profiles` MODIFY `{$column}` VARCHAR(191) NULL DEFAULT NULL");
        }

        Schema::table('tenant_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_profiles', 'lives_in_rented_property')) {
                $table->boolean('lives_in_rented_property')->nullable()->after('permanent_postal_code');
            }
            if (!Schema::hasColumn('tenant_profiles', 'canada_residency_duration')) {
                $table->string('canada_residency_duration', 20)->nullable()->after('lives_in_rented_property');
            }
            if (!Schema::hasColumn('tenant_profiles', 'canada_residency_remark')) {
                $table->string('canada_residency_remark', 100)->nullable()->after('canada_residency_duration');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            foreach (['lives_in_rented_property', 'canada_residency_duration', 'canada_residency_remark'] as $column) {
                if (Schema::hasColumn('tenant_profiles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        // NOT NULL can't be restored while "No" answers hold NULLs - blank them first.
        foreach ($this->landlordLocationColumns as $column) {
            DB::table('tenant_profiles')->whereNull($column)->update([$column => '']);
            DB::statement("ALTER TABLE `tenant_profiles` MODIFY `{$column}` VARCHAR(191) NOT NULL");
        }
    }
};

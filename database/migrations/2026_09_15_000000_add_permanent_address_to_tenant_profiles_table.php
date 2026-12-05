<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 15-09-26: optional permanent address on tenant step 1 (Present Information).
// Collected only when the tenant ticks "My permanent address is different from my current address";
// otherwise the permanent address is the current (living_*) address and these stay NULL.
// Plain text columns (no _id suffix) - the living_*_id columns already hold names, not ids.
return new class extends Migration
{
    private array $columns = [
        'permanent_address_different',
        'permanent_address',
        'permanent_house_no',
        'permanent_street',
        'permanent_country',
        'permanent_province',
        'permanent_city',
        'permanent_postal_code',
    ];

    public function up(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_profiles', 'permanent_address_different')) {
                $table->boolean('permanent_address_different')->default(false)->after('living_from');
            }
            if (!Schema::hasColumn('tenant_profiles', 'permanent_address')) {
                $table->string('permanent_address', 191)->nullable()->after('permanent_address_different');
            }
            if (!Schema::hasColumn('tenant_profiles', 'permanent_house_no')) {
                $table->string('permanent_house_no', 50)->nullable()->after('permanent_address');
            }
            if (!Schema::hasColumn('tenant_profiles', 'permanent_street')) {
                $table->string('permanent_street', 191)->nullable()->after('permanent_house_no');
            }
            if (!Schema::hasColumn('tenant_profiles', 'permanent_country')) {
                $table->string('permanent_country', 191)->nullable()->after('permanent_street');
            }
            if (!Schema::hasColumn('tenant_profiles', 'permanent_province')) {
                $table->string('permanent_province', 191)->nullable()->after('permanent_country');
            }
            if (!Schema::hasColumn('tenant_profiles', 'permanent_city')) {
                $table->string('permanent_city', 191)->nullable()->after('permanent_province');
            }
            if (!Schema::hasColumn('tenant_profiles', 'permanent_postal_code')) {
                $table->string('permanent_postal_code', 20)->nullable()->after('permanent_city');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            foreach ($this->columns as $column) {
                if (Schema::hasColumn('tenant_profiles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

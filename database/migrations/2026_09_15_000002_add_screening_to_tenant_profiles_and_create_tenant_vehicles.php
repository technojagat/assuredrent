<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 15-09-26: "Screening" tab on tenant step 1.
// Single answers live on tenant_profiles (NULL = never answered, e.g. profiles saved before the tab existed).
// A tenant can list several vehicles, so those get their own table, keyed on user_id like tenant_references.
// "SRL No." on the form is just the row position, so it isn't stored.
return new class extends Migration
{
    private array $profileColumns = [
        'smokes_or_vapes',
        'given_notice_to_landlord',
        'refused_to_pay_rent',
        'been_evicted',
        'has_criminal_record',
        'has_vehicle',
        'screening_disclosure',
    ];

    public function up(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_profiles', 'smokes_or_vapes')) {
                $table->boolean('smokes_or_vapes')->nullable()->after('canada_residency_remark');
            }
            if (!Schema::hasColumn('tenant_profiles', 'given_notice_to_landlord')) {
                // yes | no | not_applicable
                $table->string('given_notice_to_landlord', 20)->nullable()->after('smokes_or_vapes');
            }
            if (!Schema::hasColumn('tenant_profiles', 'refused_to_pay_rent')) {
                $table->boolean('refused_to_pay_rent')->nullable()->after('given_notice_to_landlord');
            }
            if (!Schema::hasColumn('tenant_profiles', 'been_evicted')) {
                $table->boolean('been_evicted')->nullable()->after('refused_to_pay_rent');
            }
            if (!Schema::hasColumn('tenant_profiles', 'has_criminal_record')) {
                $table->boolean('has_criminal_record')->nullable()->after('been_evicted');
            }
            if (!Schema::hasColumn('tenant_profiles', 'has_vehicle')) {
                $table->boolean('has_vehicle')->nullable()->after('has_criminal_record');
            }
            if (!Schema::hasColumn('tenant_profiles', 'screening_disclosure')) {
                $table->string('screening_disclosure', 200)->nullable()->after('has_vehicle');
            }
        });

        if (!Schema::hasTable('tenant_vehicles')) {
            Schema::create('tenant_vehicles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('make', 50);
                $table->string('model', 50);
                $table->unsignedSmallInteger('year');
                $table->string('license_plate', 15);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_vehicles');

        Schema::table('tenant_profiles', function (Blueprint $table) {
            foreach ($this->profileColumns as $column) {
                if (Schema::hasColumn('tenant_profiles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

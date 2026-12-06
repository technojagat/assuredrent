<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 28-10-26: the time zone the landlord generated the agreement number from, so the
// Agreement Date is shown as date + time in that zone. agreement_generated_at already holds the moment; rows
// generated before this stay NULL and are shown in the landlord's province zone.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'agreement_generated_timezone')) {
                $table->string('agreement_generated_timezone', 64)->nullable()->after('agreement_generated_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_applications', 'agreement_generated_timezone')) {
                $table->dropColumn('agreement_generated_timezone');
            }
        });
    }
};

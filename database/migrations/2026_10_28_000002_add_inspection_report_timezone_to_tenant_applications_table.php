<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 28-10-26: the time zone the tenant uploaded the move-in inspection report from, so the
// Move-in tab shows the upload date/time in it. inspection_report_uploaded_at already holds the moment; rows
// uploaded before this stay NULL and are shown in the tenant's province zone.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'inspection_report_timezone')) {
                $table->string('inspection_report_timezone', 64)->nullable()->after('inspection_report_uploaded_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_applications', 'inspection_report_timezone')) {
                $table->dropColumn('inspection_report_timezone');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 28-10-26: when the tenant FIRST uploaded the move-in inspection report. Re-uploads are
// allowed for 3 days from this moment (TenantApplication::INSPECTION_REUPLOAD_DAYS); it is never moved by a
// re-upload or a delete, so the window can't be extended. Existing reports are backfilled from
// inspection_report_uploaded_at (their latest upload -- the earliest one was never recorded).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'inspection_report_first_uploaded_at')) {
                $table->timestamp('inspection_report_first_uploaded_at')->nullable()->after('inspection_report_uploaded_at');
            }
        });

        DB::table('tenant_applications')
            ->whereNotNull('inspection_report_uploaded_at')
            ->whereNull('inspection_report_first_uploaded_at')
            ->update(['inspection_report_first_uploaded_at' => DB::raw('inspection_report_uploaded_at')]);
    }

    public function down(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_applications', 'inspection_report_first_uploaded_at')) {
                $table->dropColumn('inspection_report_first_uploaded_at');
            }
        });
    }
};

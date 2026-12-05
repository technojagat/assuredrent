<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 14-10-26: the Move-in tab's Save gets its own "saved" time, so uploading the
 * inspection report no longer un-saves the Agreement tab (both used agreement_submitted_at before).
 * Backfill: where one save already covered an inspection report, the Move-in side counts as saved too.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tenant_applications', 'movein_submitted_at')) {
            Schema::table('tenant_applications', function (Blueprint $table) {
                $table->timestamp('movein_submitted_at')->nullable()->after('agreement_submitted_at');
            });
        }

        DB::table('tenant_applications')
            ->whereNull('movein_submitted_at')
            ->whereNotNull('agreement_submitted_at')
            ->whereNotNull('inspection_report_file')
            ->update(['movein_submitted_at' => DB::raw('agreement_submitted_at')]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenant_applications', 'movein_submitted_at')) {
            Schema::table('tenant_applications', function (Blueprint $table) {
                $table->dropColumn('movein_submitted_at');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 06-10-26: when the tenant pressed "Save" on the Agreement tab, confirming the
 * signed agreement (and inspection report, if any) are uploaded. Cleared again when the tenant re-uploads
 * a file or changes the move-in date, so the tab shows "unsaved changes" until they save again.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tenant_applications', 'agreement_submitted_at')) {
            Schema::table('tenant_applications', function (Blueprint $table) {
                $table->timestamp('agreement_submitted_at')->nullable()->after('inspection_report_uploaded_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenant_applications', 'agreement_submitted_at')) {
            Schema::table('tenant_applications', function (Blueprint $table) {
                $table->dropColumn('agreement_submitted_at');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 06-10-26: the tenant's filled-in move-in inspection report, uploaded from the
 * Agreement tab of tenant/applications/{id} and viewable by the landlord on the applicants card.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'inspection_report_file')) {
                $table->string('inspection_report_file', 191)->nullable()->after('signed_agreement_file');
            }
            if (!Schema::hasColumn('tenant_applications', 'inspection_report_original_name')) {
                $table->string('inspection_report_original_name', 191)->nullable()->after('inspection_report_file');
            }
            if (!Schema::hasColumn('tenant_applications', 'inspection_report_uploaded_at')) {
                $table->timestamp('inspection_report_uploaded_at')->nullable()->after('inspection_report_original_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            foreach (['inspection_report_uploaded_at', 'inspection_report_original_name', 'inspection_report_file'] as $col) {
                if (Schema::hasColumn('tenant_applications', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

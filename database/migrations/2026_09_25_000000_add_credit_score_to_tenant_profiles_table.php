<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 25-09-26: the credit score the tenant enters on step 3, the scale it was out of at the time
// (admin/settings -> Credit Score, so a later change of the maximum doesn't re-scale old scores) and the bureau it was
// checked with. The report file itself stays in tenant_documents (CREDIT_REPORT).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_profiles', 'credit_score')) {
                $table->unsignedSmallInteger('credit_score')->nullable()->after('screening_disclosure');
            }
            if (!Schema::hasColumn('tenant_profiles', 'credit_score_max')) {
                $table->unsignedSmallInteger('credit_score_max')->nullable()->after('credit_score');
            }
            if (!Schema::hasColumn('tenant_profiles', 'credit_score_provider')) {
                $table->string('credit_score_provider', 191)->nullable()->after('credit_score_max');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            foreach (['credit_score_provider', 'credit_score_max', 'credit_score'] as $column) {
                if (Schema::hasColumn('tenant_profiles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

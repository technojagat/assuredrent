<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * add/update by tanmay das 14-10-26: "Agreement Date" = the day the agreement number was generated.
 * issueAgreementNumber() now sets it; this fills it in for numbers generated before that, leaving any
 * date already set (e.g. by the older approve flow) untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('tenant_applications')
            ->whereNotNull('agreement_id')
            ->whereNull('agreement_date')
            ->whereNotNull('agreement_generated_at')
            ->update(['agreement_date' => DB::raw('DATE(agreement_generated_at)')]);
    }

    public function down(): void
    {
        // Data-only backfill; nothing to undo safely (the rows it filled can't be told apart afterwards).
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 06-10-26: "Finalize Tenant" on the landlord applicants page.
 *
 * finalized_at            -- set on the ONE application a landlord has finalized for a property
 *                            (radio behaviour: finalizing another clears it here)
 * agreement_id            -- already exists; only added if missing
 * agreement_generated_at  -- when the agreement number was generated
 * agreement_generated_by  -- users.id of the landlord who generated it
 *
 * Backfill: every existing agreement number sits on an Approved application whose
 * landlord_verified_at / landlord_verified_by were written in the same save, so those are the
 * real generation time and landlord, and that application is the property's chosen tenant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'agreement_id')) {
                $table->string('agreement_id', 100)->nullable();
            }
            if (!Schema::hasColumn('tenant_applications', 'finalized_at')) {
                $table->timestamp('finalized_at')->nullable()->after('agreement_id');
            }
            if (!Schema::hasColumn('tenant_applications', 'agreement_generated_at')) {
                $table->timestamp('agreement_generated_at')->nullable()->after('finalized_at');
            }
            if (!Schema::hasColumn('tenant_applications', 'agreement_generated_by')) {
                $table->unsignedBigInteger('agreement_generated_by')->nullable()->after('agreement_generated_at');
            }
        });

        DB::table('tenant_applications')
            ->whereNotNull('agreement_id')
            ->whereNull('agreement_generated_at')
            ->update([
                'agreement_generated_at' => DB::raw('COALESCE(landlord_verified_at, updated_at)'),
                'agreement_generated_by' => DB::raw('landlord_verified_by'),
            ]);

        DB::table('tenant_applications')
            ->whereNotNull('agreement_id')
            ->where('status', 'Approved')
            ->whereNull('finalized_at')
            ->update(['finalized_at' => DB::raw('COALESCE(landlord_verified_at, updated_at)')]);
    }

    public function down(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            foreach (['agreement_generated_by', 'agreement_generated_at', 'finalized_at'] as $col) {
                if (Schema::hasColumn('tenant_applications', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 06-10-26: details captured in the "Finalize Tenant" modal.
 * final_move_on_date and agreement_file already exist and are reused.
 *
 * in_person_meeting_date -- date the landlord met the tenant in person
 * agreement_sign_by      -- date by which the tenant must sign and upload the agreement
 * agreement_sent_at      -- when the agreement email (agreement + move-in inspection form) was sent
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'in_person_meeting_date')) {
                $table->date('in_person_meeting_date')->nullable()->after('agreement_generated_by');
            }
            if (!Schema::hasColumn('tenant_applications', 'agreement_sign_by')) {
                $table->date('agreement_sign_by')->nullable()->after('in_person_meeting_date');
            }
            if (!Schema::hasColumn('tenant_applications', 'agreement_sent_at')) {
                $table->timestamp('agreement_sent_at')->nullable()->after('agreement_sign_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            foreach (['agreement_sent_at', 'agreement_sign_by', 'in_person_meeting_date'] as $col) {
                if (Schema::hasColumn('tenant_applications', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

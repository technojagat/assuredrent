<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 16-09-26: the tenant-feedback email sent to the current landlord when step 3 is submitted.
// Records when it went out and to which address, so re-submitting step 3 doesn't email the same landlord again -
// a changed landlord email gets a fresh request.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_profiles', 'landlord_feedback_requested_at')) {
                $table->timestamp('landlord_feedback_requested_at')->nullable()->after('current_landlord_email');
            }
            if (!Schema::hasColumn('tenant_profiles', 'landlord_feedback_requested_to')) {
                $table->string('landlord_feedback_requested_to', 191)->nullable()->after('landlord_feedback_requested_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            foreach (['landlord_feedback_requested_to', 'landlord_feedback_requested_at'] as $column) {
                if (Schema::hasColumn('tenant_profiles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

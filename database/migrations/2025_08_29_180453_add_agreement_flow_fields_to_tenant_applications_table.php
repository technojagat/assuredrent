<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('tenant_applications', function (Blueprint $table) {
            // who/when verified
            $table->unsignedBigInteger('landlord_verified_by')->nullable()->after('status');
            $table->timestamp('landlord_verified_at')->nullable()->after('landlord_verified_by');

            // agreement details (agreement_id already exists in your table spec; make it unique & add a nonce source)
            $table->string('agreement_id', 100)->nullable()->change();
            $table->unique('agreement_id', 'tenant_apps_agreement_id_unique');

            // tenant acceptance
            $table->timestamp('tenant_accepted_at')->nullable()->after('agreement_date');
            $table->timestamp('tenant_requested_edit_at')->nullable()->after('tenant_accepted_at');

            // pre-move-in prerequisites
            $table->string('legal_agreement_file')->nullable()->after('tenant_requested_edit_at');
            $table->string('tenant_insurance_file')->nullable()->after('legal_agreement_file');
        });
    }

    public function down(): void {
        Schema::table('tenant_applications', function (Blueprint $table) {
            $table->dropUnique('tenant_apps_agreement_id_unique');
            $table->dropColumn([
                'landlord_verified_by','landlord_verified_at',
                'tenant_accepted_at','tenant_requested_edit_at',
                'legal_agreement_file','tenant_insurance_file'
            ]);
        });
    }
};

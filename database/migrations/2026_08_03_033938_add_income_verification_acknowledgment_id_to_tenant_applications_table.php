<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 03-08-26: mirrors background_check_acknowledgment_id -- which
// required_document_acknowledgments row (context landlord_income_verification) this
// application's landlord accepted, stamped directly on tenant_applications for admin reporting.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            // add/update by tanmay das 03-08-26: explicit short constraint name -- the
            // auto-generated one (tenant_applications_income_verification_acknowledgment_id_foreign)
            // exceeds MySQL's 64-char identifier limit
            $table->foreignId('income_verification_acknowledgment_id')
                ->nullable()
                ->after('background_check_acknowledgment_id')
                ->constrained('required_document_acknowledgments', 'id', 'ta_income_verification_ack_id_fk')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            $table->dropForeign('ta_income_verification_ack_id_fk');
            $table->dropColumn('income_verification_acknowledgment_id');
        });
    }
};

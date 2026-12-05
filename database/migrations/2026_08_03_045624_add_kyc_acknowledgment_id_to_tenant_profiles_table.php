<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 03-08-26: which required_document_acknowledgments row (context
// tenant_kyc_verification) this tenant accepted before starting/retrying Didit KYC --
// per tenant profile (not per verification attempt), mirroring background_check_acknowledgment_id
// and income_verification_acknowledgment_id on tenant_applications.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            $table->foreignId('kyc_acknowledgment_id')
                ->nullable()
                ->after('status')
                ->constrained('required_document_acknowledgments', 'id', 'tp_kyc_ack_id_fk')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            $table->dropForeign('tp_kyc_ack_id_fk');
            $table->dropColumn('kyc_acknowledgment_id');
        });
    }
};

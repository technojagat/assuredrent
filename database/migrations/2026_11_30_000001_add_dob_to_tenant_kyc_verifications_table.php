<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 30-11-26: store Date of Birth & document type extracted from Didit ID verification
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_kyc_verifications')) {
            Schema::table('tenant_kyc_verifications', function (Blueprint $table) {
                if (!Schema::hasColumn('tenant_kyc_verifications', 'id_date_of_birth')) {
                    $table->date('id_date_of_birth')->nullable()->after('id_full_name');
                }
                if (!Schema::hasColumn('tenant_kyc_verifications', 'id_document_type')) {
                    $table->string('id_document_type', 100)->nullable()->after('id_date_of_birth');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_kyc_verifications')) {
            Schema::table('tenant_kyc_verifications', function (Blueprint $table) {
                foreach (['id_document_type', 'id_date_of_birth'] as $col) {
                    if (Schema::hasColumn('tenant_kyc_verifications', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};

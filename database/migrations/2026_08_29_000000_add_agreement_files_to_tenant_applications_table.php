<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 29-08-26
 *
 * The landlord's "Upload & Submit" agreement modal, the landlord/tenant Agreement tabs, both
 * download-agreement routes and uploadSignedAgreement() all read or write
 * tenant_applications.agreement_file / signed_agreement_file -- but neither column ever existed.
 * Eloquent returns null for an undefined attribute instead of throwing, so the uploaded agreement
 * was silently discarded and the Agreement tab (gated on agreement_file) never appeared.
 *
 * tenant_applications came from the SQL dump, so each column is hasColumn-guarded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'agreement_file')) {
                // path relative to the 'public' disk, e.g. tenants/{id}/AGREEMENT/agreement_...pdf
                $table->string('agreement_file', 191)->nullable()->after('agreement_date');
            }

            if (!Schema::hasColumn('tenant_applications', 'agreement_original_name')) {
                $table->string('agreement_original_name', 191)->nullable()->after('agreement_file');
            }

            if (!Schema::hasColumn('tenant_applications', 'signed_agreement_file')) {
                $table->string('signed_agreement_file', 191)->nullable()->after('agreement_original_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            foreach (['signed_agreement_file', 'agreement_original_name', 'agreement_file'] as $column) {
                if (Schema::hasColumn('tenant_applications', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

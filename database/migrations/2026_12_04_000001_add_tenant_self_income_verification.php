<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 04-12-26: a tenant can now start an income verification from their own profile page.
 *  - income_verifications.requested_by: 'landlord' (every existing row) or 'tenant'
 *  - application_id / landlord_id become nullable: a tenant's own request belongs to no application or landlord
 *    (raw MODIFY so the columns keep their type; the table came from the SQL dump)
 *  - default consent point for the new "Tenant - Income Verification Consent" checklist, only if it is still empty
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('income_verifications', 'requested_by')) {
            Schema::table('income_verifications', function (Blueprint $table) {
                $table->string('requested_by', 20)->default('landlord')->after('tenant_id');
            });
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE income_verifications MODIFY application_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE income_verifications MODIFY landlord_id BIGINT UNSIGNED NULL');
        }

        if (! DB::table('required_documents')->where('context', 'tenant_income_verification')->exists()) {
            $now = now();
            DB::table('required_documents')->insert([
                [
                    'context' => 'tenant_income_verification',
                    'label' => 'I authorize AssuredRent and its banking partner Inverite to securely access my bank account information to verify my income.',
                    'description' => 'You sign in to your bank on Inverite\'s secure page. AssuredRent never sees or stores your bank password.',
                    'sort_order' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'context' => 'tenant_income_verification',
                    'label' => 'I understand that the verified income result is saved on my AssuredRent tenant profile.',
                    'description' => null,
                    'sort_order' => 2, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql'
            && ! DB::table('income_verifications')->whereNull('application_id')->orWhereNull('landlord_id')->exists()) {
            DB::statement('ALTER TABLE income_verifications MODIFY application_id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE income_verifications MODIFY landlord_id BIGINT UNSIGNED NOT NULL');
        }

        if (Schema::hasColumn('income_verifications', 'requested_by')) {
            Schema::table('income_verifications', function (Blueprint $table) {
                $table->dropColumn('requested_by');
            });
        }
    }
};

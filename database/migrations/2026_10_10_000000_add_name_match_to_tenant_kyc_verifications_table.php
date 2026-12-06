<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 10-10-26: name on the Didit-scanned ID vs the tenant's registered name.
return new class extends Migration
{
    private const COLUMNS = [
        'id_first_name', 'id_last_name', 'id_full_name',
        'name_match_status', 'name_match_reason', 'name_checked_at',
    ];

    public function up(): void
    {
        Schema::table('tenant_kyc_verifications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_kyc_verifications', 'id_first_name')) {
                $table->string('id_first_name', 191)->nullable()->after('rejection_reason');
            }
            if (!Schema::hasColumn('tenant_kyc_verifications', 'id_last_name')) {
                $table->string('id_last_name', 191)->nullable()->after('id_first_name');
            }
            if (!Schema::hasColumn('tenant_kyc_verifications', 'id_full_name')) {
                $table->string('id_full_name', 191)->nullable()->after('id_last_name');
            }
            // match | partial | mismatch | unavailable (NULL = not checked yet)
            if (!Schema::hasColumn('tenant_kyc_verifications', 'name_match_status')) {
                $table->string('name_match_status', 20)->nullable()->after('id_full_name');
            }
            // Why it isn't a full match; NULL when it matches.
            if (!Schema::hasColumn('tenant_kyc_verifications', 'name_match_reason')) {
                $table->string('name_match_reason', 500)->nullable()->after('name_match_status');
            }
            if (!Schema::hasColumn('tenant_kyc_verifications', 'name_checked_at')) {
                $table->timestamp('name_checked_at')->nullable()->after('name_match_reason');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_kyc_verifications', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                if (Schema::hasColumn('tenant_kyc_verifications', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 27-10-26: when the tenant submitted the profile for approval (wizard step 4) and the
// time zone they submitted from - the same pair tenant_applications and properties already record. Existing rows
// stay NULL; the admin list falls back to created_at in the tenant's province zone for them.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_profiles', 'submitted_at')) {
                $table->timestamp('submitted_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('tenant_profiles', 'submission_timezone')) {
                $table->string('submission_timezone', 64)->nullable()->after('submitted_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            foreach (['submission_timezone', 'submitted_at'] as $col) {
                if (Schema::hasColumn('tenant_profiles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 17-08-26
 *
 * The second tenancy form is now only collected when the property's province has a
 * `lease_form_2_label` configured (only Ontario at the moment). Applications filed in every
 * other province never post that upload, so the column can no longer be NOT NULL.
 *
 * Raw SQL rather than a Blueprint change: `tenant_applications` was created from the SQL dump
 * and a Blueprint ->change() would rewrite the column from the migration's own definition,
 * which risks drifting from what's actually in the database.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('tenant_applications', 'orea_400_form')) {
            DB::statement('ALTER TABLE `tenant_applications` MODIFY `orea_400_form` VARCHAR(191) NULL DEFAULT NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenant_applications', 'orea_400_form')) {
            // Rows filed without a second form would break a plain NOT NULL, so blank them first.
            DB::table('tenant_applications')->whereNull('orea_400_form')->update(['orea_400_form' => '']);
            DB::statement('ALTER TABLE `tenant_applications` MODIFY `orea_400_form` VARCHAR(191) NOT NULL');
        }
    }
};

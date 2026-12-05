<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 16-09-26: the "My current address is the same as my permanent address" tick on tenant
// step 1, stored exactly as the tenant left it. NULL = never answered (profiles saved before the checkbox existed),
// so step 1 can tell a real answer from a default. Profiles that had already said their addresses differ are
// backfilled as 0 - that was an explicit answer. Flag-0 rows stay NULL: 0 was only the column default there.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tenant_profiles', 'current_address_same')) {
            Schema::table('tenant_profiles', function (Blueprint $table) {
                $table->boolean('current_address_same')->nullable()->after('permanent_address_different');
            });
        }

        DB::table('tenant_profiles')
            ->where('permanent_address_different', 1)
            ->whereNull('current_address_same')
            ->update(['current_address_same' => 0]);
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_profiles', 'current_address_same')) {
                $table->dropColumn('current_address_same');
            }
        });
    }
};

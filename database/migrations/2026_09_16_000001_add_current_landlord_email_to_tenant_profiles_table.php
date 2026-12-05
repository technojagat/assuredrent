<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 16-09-26: landlord email on tenant step 1 (Landlord Information), stored lower-cased.
// Collected only when the tenant lives in a rented property. Nullable: "No" answers and profiles saved before
// the field existed have none. 191 = the project's default string length (AppServiceProvider).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_profiles', 'current_landlord_email')) {
                $table->string('current_landlord_email', 191)->nullable()->after('current_landlord_mobile');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_profiles', 'current_landlord_email')) {
                $table->dropColumn('current_landlord_email');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 15-09-26: landlord mobile number on tenant step 1 (Landlord Information).
// Collected only when the tenant lives in a rented property, stored as 999-999-9999 like users.mobile.
// Nullable: "No" answers and profiles saved before the field existed have none.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_profiles', 'current_landlord_mobile')) {
                $table->string('current_landlord_mobile', 20)->nullable()->after('current_landlord_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_profiles', 'current_landlord_mobile')) {
                $table->dropColumn('current_landlord_mobile');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            // Add tenant_address column to store the selected address
            $table->string('tenant_address')->nullable()->after('user_id');
            
            // Change location columns from integer IDs to text
            $table->string('living_country_id')->change();
            $table->string('living_province_id')->change();
            $table->string('living_city_id')->change();
            $table->string('current_landlord_country_id')->change();
            $table->string('current_landlord_province_id')->change();
            $table->string('current_landlord_city_id')->change();
        });
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            $table->dropColumn('tenant_address');
            
            // Revert back to integer - NOTE: This may fail if you have non-numeric data
            // You might need to handle data migration separately
            $table->integer('living_country_id')->change();
            $table->integer('living_province_id')->change();
            $table->integer('living_city_id')->change();
            $table->integer('current_landlord_country_id')->change();
            $table->integer('current_landlord_province_id')->change();
            $table->integer('current_landlord_city_id')->change();
        });
    }
};
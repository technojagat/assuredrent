<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, make sure we don't have foreign key constraints
        Schema::table('properties', function (Blueprint $table) {
            // Drop foreign key constraints if they exist
            $table->dropForeign(['property_country']);
            $table->dropForeign(['property_state']);
            $table->dropForeign(['property_city']);
        });

        // Change column types from unsigned big integer to string
        Schema::table('properties', function (Blueprint $table) {
            $table->string('property_country', 100)->change();
            $table->string('property_state', 100)->change();
            $table->string('property_city', 100)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This is complex to reverse - we would need to convert strings back to IDs
        // For safety, we'll just log a warning
        Schema::table('properties', function (Blueprint $table) {
            // Cannot automatically revert - would need data mapping
        });
    }
};

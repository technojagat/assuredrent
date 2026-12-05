<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * add/update by tanmay das 29-08-26
 *
 * properties.property_status is an ENUM, so 'sold-out' -> 'rented-out' cannot be a plain UPDATE:
 * the new value has to exist in the enum before any row can hold it, and the old one can only be
 * dropped once no row still uses it. Hence the three steps -- widen, migrate the data, narrow.
 *
 * "Rented-out" is the accurate word for a rental marketplace; nothing here is sold.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. allow both values at once
        DB::statement("ALTER TABLE `properties`
            MODIFY `property_status`
            ENUM('pending','approved','rejected','sold-out','rented-out')
            NOT NULL DEFAULT 'pending'");

        // 2. move every existing row across
        DB::table('properties')->where('property_status', 'sold-out')
            ->update(['property_status' => 'rented-out']);

        // 3. drop the old value now that nothing uses it
        DB::statement("ALTER TABLE `properties`
            MODIFY `property_status`
            ENUM('pending','approved','rejected','rented-out')
            NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `properties`
            MODIFY `property_status`
            ENUM('pending','approved','rejected','sold-out','rented-out')
            NOT NULL DEFAULT 'pending'");

        DB::table('properties')->where('property_status', 'rented-out')
            ->update(['property_status' => 'sold-out']);

        DB::statement("ALTER TABLE `properties`
            MODIFY `property_status`
            ENUM('pending','approved','rejected','sold-out')
            NOT NULL DEFAULT 'pending'");
    }
};

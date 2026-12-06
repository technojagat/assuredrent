<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL enum alteration via raw statement (table is MyISAM in your dump)
        DB::statement("ALTER TABLE `properties`
            MODIFY `property_status`
            ENUM('pending','approved','rejected','sold-out')
            NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `properties`
            MODIFY `property_status`
            ENUM('pending','approved','rejected')
            NOT NULL DEFAULT 'pending'");
    }
};

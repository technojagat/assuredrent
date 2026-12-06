<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // If you're using MySQL, modify the ENUM directly via raw SQL
        DB::statement("ALTER TABLE users MODIFY COLUMN status ENUM('active', 'suspended', 'archived', 'deleted') NOT NULL DEFAULT 'active'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN status ENUM('active', 'suspended', 'archived') NOT NULL DEFAULT 'active'");
    }
};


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
        Schema::table('users', function (Blueprint $table) {
            //
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
                $table->string('mobile')->nullable();
                $table->enum('role', ['landlord', 'tenant', 'admin'])->default('tenant');
                $table->string('house_no')->nullable();
                $table->string('street_name')->nullable();
                $table->string('country')->default('Canada');
                $table->string('province')->nullable();
                $table->string('city')->nullable();
        });
    }
};

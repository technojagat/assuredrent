<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        if (!Schema::hasColumn('users', 'mobile')) {
            $table->string('mobile')->nullable();
        }

        if (!Schema::hasColumn('users', 'role')) {
            $table->enum('role', ['admin', 'landlord', 'tenant'])->default('tenant');
        }

        if (!Schema::hasColumn('users', 'house_no')) {
            $table->string('house_no')->nullable();
        }

        if (!Schema::hasColumn('users', 'street_name')) {
            $table->string('street_name')->nullable();
        }

        if (!Schema::hasColumn('users', 'country')) {
            $table->string('country')->nullable()->default('Canada');
        }

        if (!Schema::hasColumn('users', 'province')) {
            $table->string('province')->nullable();
        }

        if (!Schema::hasColumn('users', 'city')) {
            $table->string('city')->nullable();
        }
    });
}


    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'mobile', 'role', 'house_no',
                'street_name', 'country', 'province', 'city'
            ]);
        });
    }
};


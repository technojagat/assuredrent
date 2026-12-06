<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('created_ip', 45)->nullable()->after('reject_reason');
            $table->string('created_user_agent', 191)->nullable()->after('created_ip');

        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['created_ip', 'created_user_agent']);
        });
    }
};

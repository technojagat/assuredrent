<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            // App ID like ASR-YYYYMMDD-000001
            $table->string('application_id')->nullable()->unique()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', function (Blueprint $table) {
            $table->dropColumn('application_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_complaints', function (Blueprint $table) {
            $table->text('reject_reason')->nullable()->after('status');
        });

        Schema::table('landlord_complaints', function (Blueprint $table) {
            $table->text('reject_reason')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_complaints', function (Blueprint $table) {
            $table->dropColumn('reject_reason');
        });

        Schema::table('landlord_complaints', function (Blueprint $table) {
            $table->dropColumn('reject_reason');
        });
    }
};

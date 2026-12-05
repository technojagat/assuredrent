<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 11-07-26
return new class extends Migration {
    public function up(): void {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'bi_weekly')) {
                $table->decimal('bi_weekly', 10, 2)
                    ->nullable()
                    ->after('remarks');
            }
        });
    }

    public function down(): void {
        Schema::table('tenant_applications', function (Blueprint $table) {
            $table->dropColumn(['bi_weekly']);
        });
    }
};

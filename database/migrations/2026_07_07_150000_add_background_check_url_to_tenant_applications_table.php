<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 07-07-26
return new class extends Migration {
    public function up(): void {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'background_check_url')) {
                $table->string('background_check_url', 512)
                    ->nullable()
                    ->after('background_check_note');
            }
        });
    }

    public function down(): void {
        Schema::table('tenant_applications', function (Blueprint $table) {
            $table->dropColumn(['background_check_url']);
        });
    }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 01-07-26
return new class extends Migration {
    public function up(): void {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'landlord_background_check_status')) {
                $table->enum('landlord_background_check_status', ['pending', 'checked'])
                    ->nullable()
                    ->default(null)
                    ->after('landlord_verified_at');
            }

            if (!Schema::hasColumn('tenant_applications', 'background_check_note')) {
                $table->text('background_check_note')
                    ->nullable()
                    ->after('landlord_background_check_status');
            }
        });
    }

    public function down(): void {
        Schema::table('tenant_applications', function (Blueprint $table) {
            $table->dropColumn(['landlord_background_check_status', 'background_check_note']);
        });
    }
};

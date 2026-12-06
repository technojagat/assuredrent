<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('background_check_payments', function (Blueprint $t) {
            $t->timestamp('invoiced_at')->nullable()->after('paid_at');
        });
    }
    public function down(): void {
        Schema::table('background_check_payments', function (Blueprint $t) {
            $t->dropColumn('invoiced_at');
        });
    }
};

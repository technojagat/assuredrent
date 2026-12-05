<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('property_communication', function (Blueprint $table) {
            $table->date('final_move_on_date')->nullable()->after('email_sent_at');
            $table->date('agreement_date')->nullable()->after('final_move_on_date');
            $table->date('proposed_move_in')->nullable()->after('agreement_date');
        });
    }

    public function down(): void {
        Schema::table('property_communication', function (Blueprint $table) {
            $table->dropColumn(['final_move_on_date','agreement_date','proposed_move_in']);
        });
    }
};

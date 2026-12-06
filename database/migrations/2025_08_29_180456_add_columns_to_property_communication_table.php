<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('property_communication', function (Blueprint $table) {
            $table->enum('sender_role', ['landlord','tenant'])->default('landlord')->after('tenant_application_id');
            $table->timestamp('email_sent_at')->nullable()->after('remarks');
            $table->string('email_message_id', 191)->nullable()->after('email_sent_at'); // for idempotency if needed
        });
    }

    public function down(): void {
        Schema::table('property_communication', function (Blueprint $table) {
            $table->dropColumn(['sender_role','email_sent_at','email_message_id']);
        });
    }
};

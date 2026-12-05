<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 07-10-26: one row per reference request emailed to a tenant's current landlord (step 1 ->
// Landlord Email). The landlord answers through a no-login link; answers are saved only after an OTP sent to that
// same email address is entered, and a request can be answered once.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('landlord_references')) {
            return;
        }

        Schema::create('landlord_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('tenant_profile_id')->nullable();
            $table->string('landlord_name', 150)->nullable();
            $table->string('landlord_email', 191);
            $table->timestamp('sent_at')->nullable();

            // answers: {question_key: 0..10}; comments: the optional 100-character text box
            $table->json('answers')->nullable();
            $table->string('comments', 100)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('submitted_ip', 45)->nullable();

            // OTP: only the hash is stored; attempts are counted per code, sends per request
            $table->string('otp_hash')->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->timestamp('otp_sent_at')->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->unsignedTinyInteger('otp_send_count')->default(0);

            $table->timestamps();
            $table->index(['tenant_id', 'landlord_email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landlord_references');
    }
};

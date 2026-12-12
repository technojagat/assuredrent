<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 11-12-26: raw log of every Credibled (criminal record / reference check) webhook delivery.
// Nothing is linked to applications yet -- rows are processed later once the criminal check flow exists.
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('credibled_webhook_events')) {
            return;
        }

        Schema::create('credibled_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('check_uuid', 64)->nullable()->index();
            $table->string('data_type', 50)->nullable();
            $table->string('application_status', 50)->nullable();
            // null = not verified (no secret configured), false = signature missing/invalid, true = verified
            $table->boolean('signature_valid')->nullable();
            // which signed form matched: "canonical" (Python-style sorted JSON) or "raw" (request body)
            $table->string('signature_mode', 20)->nullable();
            $table->longText('payload')->nullable();
            $table->json('headers')->nullable();
            $table->string('source_ip', 45)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credibled_webhook_events');
    }
};

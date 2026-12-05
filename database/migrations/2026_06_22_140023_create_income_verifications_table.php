<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('income_verifications', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Relationships
            |--------------------------------------------------------------------------
            */

            $table->foreignId('application_id')
                ->constrained('tenant_applications')
                ->cascadeOnDelete();

            $table->foreignId('tenant_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('property_id')
                ->nullable()
                ->constrained('properties')
                ->nullOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Inverite Request Information
            |--------------------------------------------------------------------------
            */

            $table->string('reference_id')->index();
            $table->string('request_guid')->nullable()->index();
            $table->text('iframe_url')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Inverite Credentials
            |--------------------------------------------------------------------------
            */

            $table->text('username')->nullable();
            $table->text('password')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Verification Status
            |--------------------------------------------------------------------------
            */

            $table->enum('status', [
                'pending',
                'email_sent',
                'in_progress',
                'verified',
                'failed',
                'expired',
                'cancelled',
            ])->default('pending');

            /*
            |--------------------------------------------------------------------------
            | Timeline
            |--------------------------------------------------------------------------
            */

            $table->timestamp('email_sent_at')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();

            /*
            |--------------------------------------------------------------------------
            | API Logs
            |--------------------------------------------------------------------------
            */

            $table->json('api_request')->nullable();
            $table->json('api_response')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Webhook
            |--------------------------------------------------------------------------
            */

            $table->json('webhook_payload')->nullable();
            $table->timestamp('webhook_received_at')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Error Handling
            |--------------------------------------------------------------------------
            */

            $table->unsignedSmallInteger('sync_attempts')->default(0);
            $table->text('failure_reason')->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Indexes
            |--------------------------------------------------------------------------
            */

            $table->index(['tenant_id', 'status']);
            $table->index(['application_id', 'status']);
            $table->index(['status', 'expires_at']);
            $table->index(['status', 'reminder_sent_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('income_verifications');
    }
};
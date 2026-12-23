<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 22-12-26: Rent Payment Reporting -- append-only audit trail of every step (who, what, IP,
// user agent, the actor's time zone and when), shown as the timeline on the admin details page.
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('rent_reporting_events')) {
            return;
        }

        Schema::create('rent_reporting_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('application_id')->nullable()->index();
            $table->unsignedBigInteger('consent_id')->nullable()->index();
            $table->unsignedBigInteger('report_id')->nullable()->index();
            $table->unsignedBigInteger('record_id')->nullable()->index();
            $table->string('actor_type', 20);                         // landlord | tenant | admin | system
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 60);
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('timezone', 64)->nullable();
            $table->timestamp('occurred_at');
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rent_reporting_events');
    }
};

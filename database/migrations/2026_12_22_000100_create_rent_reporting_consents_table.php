<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 22-12-26: Rent Payment Reporting -- the tenant's consent that the landlord may report their
// rent payments to FrontLobby. One row per application (re-used on resend). No foreign keys, same as the payment
// tables, so a deleted application/user never takes the consent record with it.
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('rent_reporting_consents')) {
            return;
        }

        Schema::create('rent_reporting_consents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('application_id')->unique();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('landlord_id')->index();
            $table->unsignedBigInteger('property_id')->nullable()->index();
            $table->string('agreement_id', 100)->nullable();          // agreement number at the time of the request

            $table->string('token', 64)->unique();                    // random link token, rotated on resend
            $table->string('status', 20)->default('pending');         // pending | approved | declined
            $table->unsignedInteger('request_count')->default(0);
            $table->timestamp('requested_at')->nullable();            // last time the email went out
            $table->string('requested_ip', 45)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->string('responded_ip', 45)->nullable();
            $table->string('responded_user_agent', 500)->nullable();
            $table->text('consent_text')->nullable();                 // snapshot of the wording the tenant agreed to

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rent_reporting_consents');
    }
};

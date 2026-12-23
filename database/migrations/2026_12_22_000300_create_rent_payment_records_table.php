<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 22-12-26: Rent Payment Reporting -- one row per tracked rent month of an approved consent.
// "unpaid" when the landlord reported the month, "paid" when the grace period ended without a report (system).
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('rent_payment_records')) {
            return;
        }

        Schema::create('rent_payment_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('application_id');
            $table->unsignedBigInteger('consent_id')->index();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('landlord_id')->nullable()->index();
            $table->unsignedBigInteger('property_id')->nullable()->index();
            $table->string('agreement_id', 100)->nullable();

            $table->date('period');                                   // first day of the rent month
            $table->date('due_date');                                 // local date in the property's time zone
            $table->timestamp('grace_ends_at')->nullable();           // end of the grace day, stored in app time zone
            $table->string('status', 20);                             // paid | unpaid
            $table->string('source', 30);                             // auto_grace_expired | landlord_report
            $table->unsignedBigInteger('rent_payment_report_id')->nullable()->index();
            $table->decimal('amount', 10, 2)->nullable();             // monthly rent at the time

            $table->timestamp('recorded_at')->nullable();
            $table->string('recorded_timezone', 64)->nullable();
            $table->string('recorded_by_type', 20)->nullable();       // landlord | system
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->string('recorded_ip', 45)->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(['application_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rent_payment_records');
    }
};

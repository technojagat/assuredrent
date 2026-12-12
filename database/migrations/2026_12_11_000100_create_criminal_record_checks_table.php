<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 11-12-26: Canadian Criminal Record Check (Credibled) requested by a landlord for one
// application. One row = one paid request: it is both the payment record (same column names as
// background_check_payments / income_verification_payments so the transaction lists can UNION it) and the
// Credibled check record. No foreign keys, same as the other payment tables, so a deleted application/user never
// takes the payment history with it.
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('criminal_record_checks')) {
            return;
        }

        Schema::create('criminal_record_checks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('application_id'); // indexed with status below
            $table->unsignedBigInteger('property_id')->nullable()->index();
            $table->unsignedBigInteger('landlord_id')->index();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();

            // basic | enhanced, plus the Credibled check-type uuid used for it
            $table->string('level', 20);
            $table->string('credibled_check_type_uuid', 64)->nullable();

            // snapshot of both prices at the time of purchase (cents, pre-tax)
            $table->unsignedInteger('amount_cents');                  // AssuredRent price the landlord pays
            $table->unsignedInteger('credibled_amount_cents')->default(0); // internal Credibled cost
            $table->unsignedInteger('tax_cents')->default(0);
            $table->unsignedInteger('charged_cents')->default(0);     // amount sent to Stripe (price + tax)
            $table->string('currency', 10)->default('cad');

            // payment (same names as the other payment tables)
            $table->string('status', 30)->default('pending');         // pending|created|succeeded|failed|expired
            $table->string('txn_no', 64)->nullable()->unique();
            $table->string('invoice_no', 64)->nullable()->unique();
            $table->string('stripe_checkout_session_id')->nullable()->index();
            $table->string('stripe_payment_intent_id')->nullable()->index();
            $table->string('stripe_charge_id')->nullable();
            $table->string('stripe_balance_txn_id')->nullable();
            $table->string('payment_method_type', 50)->nullable();
            $table->text('receipt_url')->nullable();
            $table->string('client_ip', 45)->nullable();
            $table->string('failure_code', 100)->nullable();
            $table->text('failure_message')->nullable();

            // Credibled
            $table->string('credibled_check_uuid', 64)->nullable()->index();
            $table->text('credibled_application_url')->nullable();
            $table->string('credibled_status', 50)->nullable();       // Waiting On Candidate | In Progress | Complete | ...
            $table->string('credibled_result', 50)->nullable();       // Cleared | Review | None
            $table->json('credibled_response')->nullable();           // last create/status payload (no PII beyond what Credibled returns)
            $table->text('credibled_error')->nullable();              // why the Credibled request failed (admin acts on it)

            $table->timestamp('requested_at')->nullable();            // checkout started
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('fulfilled_at')->nullable();            // one-time claim: Credibled call + emails ran
            $table->timestamp('submitted_at')->nullable();            // Credibled check created
            $table->timestamp('invoiced_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('status_checked_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['application_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('criminal_record_checks');
    }
};

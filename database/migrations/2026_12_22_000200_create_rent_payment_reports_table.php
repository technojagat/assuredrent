<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 22-12-26: Rent Payment Reporting -- one landlord report of missed rent months for a tenant
// who approved reporting. It is both the payment record (same column names as criminal_record_checks so the
// transaction lists can UNION it) and the FrontLobby filing record handled by admin.
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('rent_payment_reports')) {
            return;
        }

        Schema::create('rent_payment_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('consent_id')->index();
            $table->unsignedBigInteger('application_id')->index();
            $table->unsignedBigInteger('property_id')->nullable()->index();
            $table->unsignedBigInteger('landlord_id')->index();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('agreement_id', 100)->nullable();
            // rent terms snapshot from the application at the time of the report
            $table->decimal('monthly_rent_amount', 10, 2)->nullable();
            $table->unsignedTinyInteger('rent_due_day')->nullable();

            // what the landlord reports
            $table->json('unpaid_months');                            // ["2026-10", "2026-11"]
            $table->text('note')->nullable();
            $table->timestamp('landlord_declared_at')->nullable();    // declaration checkbox accepted
            $table->string('client_ip', 45)->nullable();

            // fee snapshot (cents)
            $table->unsignedInteger('amount_cents')->default(0);      // pre-tax fee from settings
            $table->unsignedInteger('tax_cents')->default(0);
            $table->unsignedInteger('charged_cents')->default(0);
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
            $table->string('failure_code', 100)->nullable();
            $table->text('failure_message')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('fulfilled_at')->nullable();            // one-time claim: paid emails ran
            $table->timestamp('invoiced_at')->nullable();

            // workflow
            $table->string('report_status', 30)->default('payment_pending'); // payment_pending|awaiting_admin|reported|rejected
            $table->timestamp('admin_due_at')->nullable();            // paid_at + 72h
            $table->text('admin_update_message')->nullable();
            $table->timestamp('admin_updated_at')->nullable();
            $table->unsignedBigInteger('admin_updated_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['report_status', 'admin_due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rent_payment_reports');
    }
};

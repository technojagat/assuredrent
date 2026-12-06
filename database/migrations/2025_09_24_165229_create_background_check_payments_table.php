<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('background_check_payments', function (Blueprint $t) {
            $t->id();

            // Entities
            $t->foreignId('application_id')->constrained('tenant_applications');
            $t->foreignId('landlord_id')->constrained('users');
            $t->foreignId('property_id')->nullable()->constrained('properties');
            $t->foreignId('tenant_id')->nullable()->constrained('tenant_profiles'); 

            // Money
            $t->string('currency', 3)->default('cad');
            $t->unsignedInteger('amount_cents'); // 500 for $5.00
            $t->enum('entry_type', ['debit','credit'])->default('debit'); // landlord's debit

            // Status / Ids / Audit
            $t->string('status')->index(); // pending|created|processing|succeeded|failed|canceled
            $t->string('txn_no')->unique();              // our internal transaction number
            $t->string('invoice_no')->nullable()->unique();
            $t->string('stripe_checkout_session_id')->nullable()->unique();
            $t->string('stripe_payment_intent_id')->nullable()->unique();
            $t->string('stripe_charge_id')->nullable()->unique();
            $t->string('stripe_balance_txn_id')->nullable()->unique();
            $t->string('payment_method_type')->nullable(); // e.g., card
            $t->string('receipt_url')->nullable();

            // Meta
            $t->ipAddress('client_ip')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->string('failure_code')->nullable();
            $t->text('failure_message')->nullable();
            $t->json('stripe_payload')->nullable();

            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void {
        Schema::dropIfExists('background_check_payments');
    }
};

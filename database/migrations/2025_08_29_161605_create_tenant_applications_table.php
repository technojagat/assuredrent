<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('tenant_applications', function (Blueprint $table) {
            $table->engine = 'MyISAM';
            $table->bigIncrements('id');

            $table->unsignedBigInteger('tenant_id');   // users.id (role tenant)  :contentReference[oaicite:13]{index=13}
            $table->unsignedBigInteger('property_id'); // properties.id           :contentReference[oaicite:14]{index=14}

            // Pre-fetched or re-uploaded doc paths (from tenant_documents)         :contentReference[oaicite:15]{index=15}
            $table->string('id_proof_1')->nullable();
            $table->string('id_proof_2')->nullable();

            // Always new
            $table->string('orea_410_form');
            $table->string('orea_400_form');

            // Payslips (3), Credit report (1), Bank statements (3)
            $table->string('pay_slip_1')->nullable();
            $table->string('pay_slip_2')->nullable();
            $table->string('pay_slip_3')->nullable();
            $table->string('credit_report')->nullable();
            $table->string('bank_statement_1')->nullable();
            $table->string('bank_statement_2')->nullable();
            $table->string('bank_statement_3')->nullable();

            // Application fields
            $table->date('requested_move_in');
            $table->string('remarks', 100)->nullable();

            // Workflow
            $table->enum('status', ['Pending','Approved','Rejected'])->default('Pending');
            $table->date('final_move_on_date')->nullable();
            $table->string('agreement_id', 100)->nullable();
            $table->date('agreement_date')->nullable();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id']);
            $table->index(['property_id']);
            $table->index(['status']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('tenant_applications');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 06-10-26: one row per "Finalize Tenant" email -- a record of exactly what
 * was sent to the tenant for an application. Values are snapshots taken at send time, and both files
 * are stored copies, so the record still shows what the tenant received even if the landlord later
 * switches tenant or the admin replaces the move-in inspection form.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_agreement_sends')) {
            return;
        }

        Schema::create('tenant_agreement_sends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_application_id')->constrained('tenant_applications')->cascadeOnDelete();
            $table->unsignedBigInteger('sent_by')->nullable();      // landlord users.id
            $table->string('sent_to', 191)->nullable();             // tenant email at send time
            $table->string('agreement_id', 100)->nullable();
            $table->date('in_person_meeting_date')->nullable();
            $table->date('final_move_on_date')->nullable();
            $table->date('agreement_sign_by')->nullable();
            $table->string('agreement_file', 191)->nullable();      // public disk path
            $table->string('agreement_original_name', 191)->nullable();
            $table->string('inspection_file', 191)->nullable();     // public disk path (copy of the admin's form)
            $table->string('inspection_original_name', 191)->nullable();
            $table->string('status', 20)->default('pending');       // pending | sent | failed
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_agreement_sends');
    }
};

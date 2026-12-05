<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('tenant_documents', function (Blueprint $table) {
      $table->id();
      $table->foreignId('user_id')->constrained()->cascadeOnDelete();

      // Categories: ID_PROOF (slots 1..2), PAY_SLIP (1..3), CREDIT_REPORT (NULL or 1), BANK_STATEMENT (1..3)
      $table->enum('category', ['ID_PROOF','PAY_SLIP','CREDIT_REPORT','BANK_STATEMENT'])->index();
      $table->tinyInteger('slot')->nullable()->comment('Use 1..N for multi-doc categories');
      $table->string('file_path', 512);
      $table->date('doc_date')->nullable();     // e.g., statement month or credit report date
      $table->timestamp('uploaded_at')->useCurrent();


      $table->timestamps();

      // Prevent duplicates for a given user/category/slot (slot may be NULL for CREDIT_REPORT)
      $table->unique(['user_id','category','slot']);
    });
  }

  public function down(): void {
    Schema::dropIfExists('tenant_documents');
  }
};

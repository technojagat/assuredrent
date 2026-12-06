<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 01-08-26: per-property / per-application audit record of
// which required-document items were checked off at submit time. `label` is copied
// from required_documents at acknowledgment time (not looked up live) so this stays an
// accurate historical record even if admin later edits or deletes that checklist item.
// Polymorphic (acknowledgable_type/id) so both Property and TenantApplication reuse
// the same table instead of two near-identical ones.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('required_document_acknowledgments', function (Blueprint $table) {
            $table->id();
            $table->morphs('acknowledgable', 'req_doc_ack_acknowledgable_index');
            $table->foreignId('required_document_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label');
            $table->timestamp('acknowledged_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('required_document_acknowledgments');
    }
};

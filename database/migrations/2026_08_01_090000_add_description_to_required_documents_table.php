<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 01-08-26: needed for the new tenant_application_consent
// context (e.g. "Consent for credit/background checks") which pairs a bold label with
// an explanatory sentence -- the existing checklist items leave this null.
// Also snapshots `context` onto each acknowledgment row at save time, same reasoning as
// the existing `label` snapshot: once required_document_id nulls out (source item
// deleted), context would otherwise be unrecoverable and admin couldn't tell a
// "required document" acknowledgment from a "consent" one in historical records.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('required_documents', function (Blueprint $table) {
            $table->text('description')->nullable()->after('label');
        });

        Schema::table('required_document_acknowledgments', function (Blueprint $table) {
            $table->string('context', 32)->nullable()->after('label');
        });

        // Backfill context for rows created before this column existed, from their
        // still-intact required_document_id (nothing has been deleted yet at this point).
        DB::table('required_document_acknowledgments as a')
            ->join('required_documents as d', 'd.id', '=', 'a.required_document_id')
            ->whereNull('a.context')
            ->update(['a.context' => DB::raw('d.context')]);
    }

    public function down(): void
    {
        Schema::table('required_documents', function (Blueprint $table) {
            $table->dropColumn('description');
        });

        Schema::table('required_document_acknowledgments', function (Blueprint $table) {
            $table->dropColumn('context');
        });
    }
};

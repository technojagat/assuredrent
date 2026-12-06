<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 01-08-26: same "snapshot, not a live lookup" reasoning as the
// existing `label`/`context` columns -- needed so the tenant's read-only application
// view can show the consent explanatory text (e.g. "The landlord reserves the right to
// conduct background and credit checks...") exactly as it was when acknowledged, even
// if admin edits the RequiredDocument's description afterwards.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('required_document_acknowledgments', function (Blueprint $table) {
            $table->text('description')->nullable()->after('label');
        });

        // Backfill rows created before this column existed, from their still-intact
        // required_document_id.
        DB::table('required_document_acknowledgments as a')
            ->join('required_documents as d', 'd.id', '=', 'a.required_document_id')
            ->whereNull('a.description')
            ->whereNotNull('d.description')
            ->update(['a.description' => DB::raw('d.description')]);
    }

    public function down(): void
    {
        Schema::table('required_document_acknowledgments', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};

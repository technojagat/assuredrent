<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// add/update by tanmay das 06-10-26: consent wording is often longer than 191 characters (the
// move-in inspection consent is 210). The admin form already accepted up to 255, so anything over
// 191 failed with a SQL error. Widened to 500 on the checklist table and on the acknowledgement
// snapshot table (which copies the label). Raw MODIFY keeps NOT NULL and the collation unchanged.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE `required_documents` MODIFY `label` VARCHAR(500) NOT NULL');
        DB::statement('ALTER TABLE `required_document_acknowledgments` MODIFY `label` VARCHAR(500) NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `required_documents` MODIFY `label` VARCHAR(191) NOT NULL');
        DB::statement('ALTER TABLE `required_document_acknowledgments` MODIFY `label` VARCHAR(191) NOT NULL');
    }
};

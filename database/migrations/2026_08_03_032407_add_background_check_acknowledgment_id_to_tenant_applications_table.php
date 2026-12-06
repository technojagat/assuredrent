<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 03-08-26: which required_document_acknowledgments row (context
// landlord_background_check) this application's landlord accepted -- kept as a direct FK
// on tenant_applications (in addition to the polymorphic acknowledgment record itself) so
// admin reporting can join straight off this table instead of the polymorphic one.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            $table->foreignId('background_check_acknowledgment_id')
                ->nullable()
                ->after('landlord_background_check_status')
                ->constrained('required_document_acknowledgments')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            $table->dropForeign(['background_check_acknowledgment_id']);
            $table->dropColumn('background_check_acknowledgment_id');
        });
    }
};

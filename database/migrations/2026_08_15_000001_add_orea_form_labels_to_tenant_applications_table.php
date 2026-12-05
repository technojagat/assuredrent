<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 15-08-26
// Snapshot of the province-specific form labels shown on the apply page at submission time,
// so an application keeps the wording the tenant actually saw even if the province's labels
// are edited later. Same snapshot idea as required_document_acknowledgments.
return new class extends Migration {
    public function up(): void {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'orea_form_card_label')) {
                $table->string('orea_form_card_label')->nullable()->after('orea_400_form');
            }
            if (!Schema::hasColumn('tenant_applications', 'orea_form_1_label')) {
                $table->string('orea_form_1_label')->nullable()->after('orea_form_card_label');
            }
            if (!Schema::hasColumn('tenant_applications', 'orea_form_2_label')) {
                $table->string('orea_form_2_label')->nullable()->after('orea_form_1_label');
            }
        });
    }

    public function down(): void {
        Schema::table('tenant_applications', function (Blueprint $table) {
            $table->dropColumn(['orea_form_card_label', 'orea_form_1_label', 'orea_form_2_label']);
        });
    }
};

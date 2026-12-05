<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 15-08-26
return new class extends Migration {
    public function up(): void {
        Schema::table('provinces', function (Blueprint $table) {
            // Nullable: only provinces that actually have OREA (or equivalent) forms will
            // carry labels -- the other 11 rows stay null rather than holding empty strings.
            if (!Schema::hasColumn('provinces', 'orea_form_card_label')) {
                $table->string('orea_form_card_label')->nullable()->after('code');
            }
            if (!Schema::hasColumn('provinces', 'orea_form_1_label')) {
                $table->string('orea_form_1_label')->nullable()->after('orea_form_card_label');
            }
            if (!Schema::hasColumn('provinces', 'orea_form_2_label')) {
                $table->string('orea_form_2_label')->nullable()->after('orea_form_1_label');
            }
        });
    }

    public function down(): void {
        Schema::table('provinces', function (Blueprint $table) {
            $table->dropColumn(['orea_form_card_label', 'orea_form_1_label', 'orea_form_2_label']);
        });
    }
};

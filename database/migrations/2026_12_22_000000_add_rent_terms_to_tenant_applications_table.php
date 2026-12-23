<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 22-12-26: finalised rent terms entered by the landlord when the agreement number is
// generated (read-only afterwards). Used by Rent Payment Reporting.
return new class extends Migration {
    public function up(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'final_rent_amount')) {
                $table->decimal('final_rent_amount', 10, 2)->nullable()->after('agreement_date');
            }
            if (!Schema::hasColumn('tenant_applications', 'rent_due_day')) {
                $table->unsignedTinyInteger('rent_due_day')->nullable()->after('final_rent_amount');
            }
            if (!Schema::hasColumn('tenant_applications', 'rent_terms_set_at')) {
                $table->timestamp('rent_terms_set_at')->nullable()->after('rent_due_day');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            foreach (['final_rent_amount', 'rent_due_day', 'rent_terms_set_at'] as $col) {
                if (Schema::hasColumn('tenant_applications', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

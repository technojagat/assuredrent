<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 01-08-26: the "I confirm that I have read, understood, and
// agree to the terms and conditions of the Lease Agreement" checkbox on the apply form
// was already validated server-side (required|accepted) but never actually persisted --
// this stores the acknowledgment so admin has a record of it per application.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            $table->boolean('lease_agreement_consent')->default(false)->after('remarks');
            $table->timestamp('lease_agreement_consented_at')->nullable()->after('lease_agreement_consent');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            $table->dropColumn(['lease_agreement_consent', 'lease_agreement_consented_at']);
        });
    }
};

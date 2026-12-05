<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 29-09-26: when the landlord sent "Request for Contact info" for an
// application (landlord applicants page). Its own column rather than relying on the consent
// snapshot, because no snapshot is written when admin has no active consent items configured.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tenant_applications', 'contact_info_requested_at')) {
            Schema::table('tenant_applications', function (Blueprint $table) {
                $table->timestamp('contact_info_requested_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenant_applications', 'contact_info_requested_at')) {
            Schema::table('tenant_applications', function (Blueprint $table) {
                $table->dropColumn('contact_info_requested_at');
            });
        }
    }
};

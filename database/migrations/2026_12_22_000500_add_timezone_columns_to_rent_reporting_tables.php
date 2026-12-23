<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 22-12-26: browser time zone + user agent next to the IP/timestamp columns already on the
// consent and report rows (the full history is in rent_reporting_events).
return new class extends Migration {
    public function up(): void
    {
        Schema::table('rent_reporting_consents', function (Blueprint $table) {
            if (!Schema::hasColumn('rent_reporting_consents', 'requested_timezone')) {
                $table->string('requested_timezone', 64)->nullable()->after('requested_ip');
            }
            if (!Schema::hasColumn('rent_reporting_consents', 'responded_timezone')) {
                $table->string('responded_timezone', 64)->nullable()->after('responded_user_agent');
            }
        });

        Schema::table('rent_payment_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('rent_payment_reports', 'client_timezone')) {
                $table->string('client_timezone', 64)->nullable()->after('client_ip');
            }
            if (!Schema::hasColumn('rent_payment_reports', 'client_user_agent')) {
                $table->string('client_user_agent', 500)->nullable()->after('client_timezone');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rent_reporting_consents', function (Blueprint $table) {
            $table->dropColumn(['requested_timezone', 'responded_timezone']);
        });
        Schema::table('rent_payment_reports', function (Blueprint $table) {
            $table->dropColumn(['client_timezone', 'client_user_agent']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 27-10-26: the time zone a landlord/tenant registered from (browser IANA zone posted by
// register/details), next to registration_ip / registration_user_agent. Existing rows stay NULL; their
// created_at keeps being shown in their province's zone.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'registration_timezone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('registration_timezone', 64)->nullable()->after('registration_user_agent');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'registration_timezone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('registration_timezone');
            });
        }
    }
};

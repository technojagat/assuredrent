<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 01-11-26: admin picks which properties show on the public homepage
// ("Latest Properties", max 6) and in what order.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (!Schema::hasColumn('properties', 'show_on_home')) {
                $table->boolean('show_on_home')->default(false)->after('property_status');
            }
            if (!Schema::hasColumn('properties', 'home_display_order')) {
                $table->unsignedSmallInteger('home_display_order')->nullable()->after('show_on_home');
            }
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            foreach (['home_display_order', 'show_on_home'] as $col) {
                if (Schema::hasColumn('properties', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

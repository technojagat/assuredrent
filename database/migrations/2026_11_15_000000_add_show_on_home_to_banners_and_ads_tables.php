<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 15-11-26: admin picks on admin/banners and admin/ads which items the homepage shows.
// Defaults to 1 so everything that is on the homepage today stays there.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['banners' => 'link_url', 'ads' => 'status'] as $table => $after) {
            if (!Schema::hasColumn($table, 'show_on_home')) {
                Schema::table($table, function (Blueprint $t) use ($after) {
                    $t->boolean('show_on_home')->default(true)->after($after);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['banners', 'ads'] as $table) {
            if (Schema::hasColumn($table, 'show_on_home')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('show_on_home');
                });
            }
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 01-11-26: banners are client advertisements -- optional website the banner links to
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('banners', 'link_url')) {
            Schema::table('banners', function (Blueprint $table) {
                $table->string('link_url', 500)->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('banners', 'link_url')) {
            Schema::table('banners', function (Blueprint $table) {
                $table->dropColumn('link_url');
            });
        }
    }
};

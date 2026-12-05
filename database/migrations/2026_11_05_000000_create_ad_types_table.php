<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 05-11-26: the Ad Type dropdown comes from this table, and ads link to it by id.
// A new row needs no code: `placement` says where its ads show (slider or logo_strip), `name` is the dropdown label.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ad_types')) {
            Schema::create('ad_types', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('placement', 30);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            DB::table('ad_types')->insert([
                ['id' => 1, 'name' => 'Banner', 'placement' => 'slider', 'sort_order' => 1, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 2, 'name' => 'Company / Brand Logo', 'placement' => 'logo_strip', 'sort_order' => 2, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (!Schema::hasColumn('ads', 'ad_type_id')) {
            Schema::table('ads', function (Blueprint $table) {
                // Every existing ad is a slider banner
                $table->unsignedBigInteger('ad_type_id')->default(1)->after('sponsor_id');
                $table->foreign('ad_type_id')->references('id')->on('ad_types')->restrictOnDelete();
            });
        }

        if (!Schema::hasColumn('ads', 'link_url')) {
            Schema::table('ads', function (Blueprint $table) {
                $table->string('link_url', 500)->nullable()->after('ad_type_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            $table->dropForeign(['ad_type_id']);
            $table->dropColumn(['ad_type_id', 'link_url']);
        });
        Schema::dropIfExists('ad_types');
    }
};

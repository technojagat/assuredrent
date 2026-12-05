<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 07-10-26: the landlord picks one image per property as its cover.
// Backfill: every existing property's first image (lowest id) becomes its cover, which is what
// images->first() already showed.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('property_images', 'is_cover')) {
            Schema::table('property_images', function (Blueprint $table) {
                $table->boolean('is_cover')->default(false)->after('image_path');
            });
        }

        $firstIds = DB::table('property_images')
            ->select(DB::raw('MIN(id) as id'))
            ->groupBy('property_id')
            ->pluck('id');

        $withCover = DB::table('property_images')->where('is_cover', 1)->pluck('property_id');

        DB::table('property_images')
            ->whereIn('id', $firstIds)
            ->whereNotIn('property_id', $withCover)
            ->update(['is_cover' => 1]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('property_images', 'is_cover')) {
            Schema::table('property_images', function (Blueprint $table) {
                $table->dropColumn('is_cover');
            });
        }
    }
};

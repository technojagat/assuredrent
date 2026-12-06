<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Keep existing 'name' for backward compatibility
            $table->string('first_name', 100)->nullable()->after('name');
            $table->string('middle_name', 100)->nullable()->after('first_name');
            $table->string('last_name', 100)->nullable()->after('middle_name');
            $table->string('avatar')->nullable()->after('email'); // stores path like "avatars/xyz.jpg"
        });

        // Optional: backfill first/last from existing 'name'
        DB::table('users')->select('id', 'name')->orderBy('id')->chunkById(500, function ($chunk) {
            foreach ($chunk as $row) {
                if (!$row->name) continue;
                $parts = preg_split('/\s+/', trim($row->name), 2);
                $first = $parts[0] ?? null;
                $last  = $parts[1] ?? null;
                DB::table('users')->where('id', $row->id)->update([
                    'first_name' => $first,
                    'last_name'  => $last,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'middle_name', 'last_name', 'avatar']);
        });
    }
};

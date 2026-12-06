<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 09-10-26: reference "Relation" options move from a hardcoded list to an
// admin-managed table; tenant_references now points at it by id.
return new class extends Migration
{
    private const DEFAULTS = [
        'Child', 'Colleague', 'Friend', 'Other', 'Other Family',
        'Parent', 'Roommate', 'Sibling', 'Significant Other', 'Spouse',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('relationships')) {
            Schema::create('relationships', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (DB::table('relationships')->count() === 0) {
            $now = now();
            DB::table('relationships')->insert(array_map(fn ($name, $i) => [
                'name' => $name, 'sort_order' => $i + 1, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ], self::DEFAULTS, array_keys(self::DEFAULTS)));
        }

        if (!Schema::hasColumn('tenant_references', 'relation_id')) {
            Schema::table('tenant_references', function (Blueprint $table) {
                $table->foreignId('relation_id')->nullable()->after('relation')
                    ->constrained('relationships')->restrictOnDelete();
            });
        }

        // Backfill from the old free-text name (case-insensitive).
        DB::statement('UPDATE tenant_references tr JOIN relationships r ON LOWER(TRIM(tr.relation)) = LOWER(r.name)
                       SET tr.relation_id = r.id WHERE tr.relation_id IS NULL');

        // The legacy text column is no longer written; raw MODIFY keeps the dump's collation.
        DB::statement('ALTER TABLE tenant_references MODIFY `relation` VARCHAR(191) NULL DEFAULT NULL');
    }

    public function down(): void
    {
        DB::statement('UPDATE tenant_references tr JOIN relationships r ON r.id = tr.relation_id
                       SET tr.relation = r.name WHERE tr.relation IS NULL');
        DB::statement("UPDATE tenant_references SET relation = 'Other' WHERE relation IS NULL");
        DB::statement('ALTER TABLE tenant_references MODIFY `relation` VARCHAR(191) NOT NULL');

        if (Schema::hasColumn('tenant_references', 'relation_id')) {
            Schema::table('tenant_references', function (Blueprint $table) {
                $table->dropConstrainedForeignId('relation_id');
            });
        }
        Schema::dropIfExists('relationships');
    }
};

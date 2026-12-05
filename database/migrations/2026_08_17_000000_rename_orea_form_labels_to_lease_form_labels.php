<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 17-08-26
 *
 * The three province form-label columns were named `orea_*` after the Ontario forms, which is
 * a misnomer everywhere else (AREA in Alberta, TAL in Québec, ...). Renamed to `lease_*` on
 * both the provinces reference table and the per-application snapshot on tenant_applications.
 *
 * Each rename is guarded so the migration is safe on a database where 2026_08_15_000000 /
 * 2026_08_15_000001 ran (old names present) and on one where it already carries the new names.
 */
return new class extends Migration
{
    private array $columns = [
        'orea_form_card_label' => 'lease_form_card_label',
        'orea_form_1_label'    => 'lease_form_1_label',
        'orea_form_2_label'    => 'lease_form_2_label',
    ];

    public function up(): void
    {
        $this->rename($this->columns);
    }

    public function down(): void
    {
        $this->rename(array_flip($this->columns));
    }

    private function rename(array $map): void
    {
        foreach (['provinces', 'tenant_applications'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $map) {
                foreach ($map as $from => $to) {
                    if (Schema::hasColumn($tableName, $from) && ! Schema::hasColumn($tableName, $to)) {
                        $table->renameColumn($from, $to);
                    }
                }
            });
        }
    }
};

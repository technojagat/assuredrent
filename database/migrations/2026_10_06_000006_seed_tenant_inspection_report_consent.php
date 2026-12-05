<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// add/update by tanmay das 06-10-26: default consent the tenant must tick before uploading the move-in
// inspection report. Admin edits it at admin/acknowledgement-details -> Tenant -> Inspection Report Consent.
// Only inserted when the context has no items yet, so admin edits are never overwritten.
return new class extends Migration
{
    private const CONTEXT = 'tenant_inspection_report';

    private const ITEMS = [
        'I confirm that I have reviewed this Move-In Inspection Report and acknowledge the conditions, deficiencies, and existing damage documented above, including photographs and/or videos provided where applicable.',
    ];

    public function up(): void
    {
        if (DB::table('required_documents')->where('context', self::CONTEXT)->exists()) {
            return;
        }

        $now = now();
        foreach (self::ITEMS as $i => $label) {
            DB::table('required_documents')->insert([
                'context' => self::CONTEXT,
                'label' => $label,
                'description' => null,
                'sort_order' => $i + 1,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('required_documents')
            ->where('context', self::CONTEXT)
            ->whereIn('label', self::ITEMS)
            ->delete();
    }
};

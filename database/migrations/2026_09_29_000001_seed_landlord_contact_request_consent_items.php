<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// add/update by tanmay das 29-09-26: default consent points for "Request for Contact info", so the
// popup appears out of the box. Admin edits them at admin/acknowledgement-details -> Landlord ->
// Contact Info Request Consent. Only inserted when the context has no items yet, so admin edits
// are never overwritten.
return new class extends Migration
{
    private const CONTEXT = 'landlord_contact_request';

    private const ITEMS = [
        "I am requesting this tenant's contact details only to discuss this rental application.",
        "I will not share the tenant's contact details with anyone else or use them for marketing.",
        'I understand the tenant will be notified by email that I requested their contact info.',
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

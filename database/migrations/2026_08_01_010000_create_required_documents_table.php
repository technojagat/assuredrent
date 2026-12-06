<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 01-08-26: admin-managed checklist shown to landlords before
// creating a property and to tenants before applying to one (previously hardcoded <ol>
// lists in landlord/properties/create.blade.php and tenant/property_applications/create.blade.php).
// `context` keeps both checklists in one table/admin screen instead of two near-duplicate ones.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('required_documents', function (Blueprint $table) {
            $table->id();
            $table->string('context', 32); // 'landlord_property' | 'tenant_application'
            $table->string('label');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['context', 'is_active', 'sort_order']);
        });

        // Seed with the real items that were previously hardcoded in the two Blade
        // views (the "DDD"/"EEEE"/"FFFF" placeholder rows were test filler, not
        // dropped by accident -- admins can add real items for those slots here).
        $now = now();

        DB::table('required_documents')->insert([
            ['context' => 'landlord_property', 'label' => 'Property Pictures', 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['context' => 'landlord_property', 'label' => "Landlord's Tenancy Agreement copy without Tenant Name", 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['context' => 'landlord_property', 'label' => 'Two pieces of Govt. issued ID (e.g. Driving Lisc, Passport, PR Card etc)', 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

            ['context' => 'tenant_application', 'label' => 'Last three months paystub', 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['context' => 'tenant_application', 'label' => 'Last three months Bank Statement', 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['context' => 'tenant_application', 'label' => 'Two pieces of Govt. issued ID (e.g. Driving Lisc, Passport, PR Card etc)', 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('required_documents');
    }
};

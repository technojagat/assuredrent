<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 06-11-26: property tax document (PDF) uploaded with the property, beside the agreement
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (!Schema::hasColumn('properties', 'property_tax_file_path')) {
                $table->string('property_tax_file_path', 255)->nullable()->after('agreement_original_name');
            }
            if (!Schema::hasColumn('properties', 'property_tax_original_name')) {
                $table->string('property_tax_original_name', 255)->nullable()->after('property_tax_file_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            foreach (['property_tax_original_name', 'property_tax_file_path'] as $col) {
                if (Schema::hasColumn('properties', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->enum('parking_type', ['none', 'one', 'two', 'street'])
                  ->nullable()
                  ->after('no_of_washrooms');

            $table->boolean('pet_friendly')
                  ->default(false)
                  ->after('parking_type');

            $table->enum('smoking_vaping', ['allowed', 'not_allowed'])
                  ->default('not_allowed')
                  ->after('pet_friendly');

            $table->boolean('wifi_included')
                  ->default(false)
                  ->after('smoking_vaping');

            $table->enum('utilities_type', ['included', 'one_third', 'as_agreed'])
                  ->nullable()
                  ->after('wifi_included');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn([
                'parking_type',
                'pet_friendly',
                'smoking_vaping',
                'wifi_included',
                'utilities_type',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class NewSponsorsAddressFields extends Migration
{
    public function up()
    {
        Schema::table('sponsors', function (Blueprint $table) {
            // Rename old address field to street_name (will be split)
            $table->renameColumn('address', 'street_name');
            
            // Add new fields
            $table->string('house_no')->nullable()->after('sponsor_address');
            $table->string('country')->nullable()->after('street_name');
            $table->string('province')->nullable()->after('country');
            $table->string('city')->nullable()->after('province');
            
            // Drop old country_id, province_id, city_id columns if they exist
            if (Schema::hasColumn('sponsors', 'country_id')) {
                $table->dropColumn('country_id');
            }
            if (Schema::hasColumn('sponsors', 'province_id')) {
                $table->dropColumn('province_id');
            }
            if (Schema::hasColumn('sponsors', 'city_id')) {
                $table->dropColumn('city_id');
            }
        });
    }

    public function down()
    {
        Schema::table('sponsors', function (Blueprint $table) {
            $table->renameColumn('street_name', 'address');
            $table->dropColumn(['house_no', 'country', 'province', 'city']);
            
            $table->string('country_id')->nullable();
            $table->string('province_id')->nullable();
            $table->string('city_id')->nullable();
        });
    }
}
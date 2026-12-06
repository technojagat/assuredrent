<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('sponsors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('country_id')->nullable();
            $table->unsignedBigInteger('province_id')->nullable();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->string('address')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('business_name')->nullable();
            $table->string('communication_mobile')->nullable();
            $table->string('business_mobile')->nullable();
            $table->string('personal_mobile')->nullable();
            $table->string('business_email')->nullable();
            $table->string('communication_email')->nullable();
            $table->text('remarks')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            // Foreign keys if you have countries/provinces/cities tables
            // $table->foreign('country_id')->references('id')->on('countries');
            // $table->foreign('province_id')->references('id')->on('provinces');
            // $table->foreign('city_id')->references('id')->on('cities');
        });
    }

    public function down()
    {
        Schema::dropIfExists('sponsors');
    }
};
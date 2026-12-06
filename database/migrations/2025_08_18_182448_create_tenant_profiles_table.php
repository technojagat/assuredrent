<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('tenant_profiles', function (Blueprint $table) {
      $table->id();
      $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

      // Present living address
      $table->string('living_house_no', 50)->nullable();
      $table->string('living_street', 255)->nullable();
      $table->string('living_postal_code', 20)->nullable();
      $table->unsignedBigInteger('living_country_id')->nullable();
      $table->unsignedBigInteger('living_province_id')->nullable();
      $table->unsignedBigInteger('living_city_id')->nullable();
      $table->date('living_from')->nullable();

      // Current landlord
      $table->string('current_landlord_name', 150)->nullable();
      $table->string('current_landlord_house_no', 50)->nullable();
      $table->string('current_landlord_street', 255)->nullable();
      $table->string('current_landlord_postal_code', 20)->nullable();
      $table->unsignedBigInteger('current_landlord_country_id')->nullable();
      $table->unsignedBigInteger('current_landlord_province_id')->nullable();
      $table->unsignedBigInteger('current_landlord_city_id')->nullable();

      $table->timestamps();
    });
  }

  public function down(): void {
    Schema::dropIfExists('tenant_profiles');
  }
};

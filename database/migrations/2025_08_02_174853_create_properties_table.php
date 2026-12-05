<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('property_title');
            $table->text('property_description')->nullable();
            $table->unsignedInteger('no_of_bedrooms')->nullable();
            $table->unsignedInteger('no_of_washrooms')->nullable();
            $table->enum('washing_machine', ['yes', 'no', 'shared'])->default('no');
            $table->boolean('separate_entrance')->default(0);
            $table->enum('house_type', ['Basement', '1st Floor', 'Full House(Apartment)'])->nullable();
            $table->enum('basement_type', ['Normal', 'Walkout'])->nullable();
            $table->enum('property_type', ['House', 'Apartment'])->nullable();
            $table->string('property_country')->nullable();
            $table->string('property_state')->nullable();
            $table->string('property_city')->nullable();
            $table->string('property_pin')->nullable();
            $table->string('property_address');
            $table->decimal('property_price', 10, 2);
            $table->enum('property_status', ['0', '1'])->default('0'); // 0 = pending, 1 = approved
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};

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
        Schema::create('tenant_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_application_id')->constrained()->onDelete('cascade');

            $table->string('name');
            $table->string('address');
            $table->string('phone');
            $table->string('email');
            $table->string('years_known');
            $table->string('relation');
            $table->string('reference_file')->nullable(); // optional upload

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenant_references');
    }
};

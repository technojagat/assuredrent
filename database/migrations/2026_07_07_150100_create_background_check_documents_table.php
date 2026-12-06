<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 07-07-26
return new class extends Migration {
    public function up(): void {
        Schema::create('background_check_documents', function (Blueprint $t) {
            $t->id();

            $t->foreignId('application_id')->constrained('tenant_applications')->cascadeOnDelete();
            $t->foreignId('tenant_id')->constrained('users');
            $t->foreignId('landlord_id')->constrained('users');
            $t->foreignId('property_id')->constrained('properties');

            $t->string('file_path', 512);
            $t->string('original_name');
            $t->enum('file_type', ['image', 'pdf']);

            $t->timestamps();

            $t->index(['application_id']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('background_check_documents');
    }
};

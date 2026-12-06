<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('landlord_complaints', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('landlord_id');
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('tenant_application_id');
            $table->string('document_path'); // required, single doc
            $table->text('remark')->nullable();
            $table->date('complaint_date')->nullable(); // auto-stored in controller
            $table->enum('status', ['pending','approved','rejected'])->default('pending');
            $table->timestamps();

            $table->unique(['tenant_id','tenant_application_id'], 'uniq_tenant_app_complaint');

            $table->foreign('tenant_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('landlord_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->foreign('tenant_application_id')->references('id')->on('tenant_applications')->onDelete('cascade');
        });
    }

    public function down(): void {
        Schema::dropIfExists('landlord_complaints');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('property_communication', function (Blueprint $table) {
            $table->engine = 'MyISAM';
            $table->bigIncrements('id');
            $table->unsignedBigInteger('property_id');
            $table->unsignedBigInteger('tenant_application_id');
            $table->text('remarks');
            $table->timestamp('created_at')->useCurrent(); // per requirement
            $table->index(['property_id','tenant_application_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('property_communication');
    }
};

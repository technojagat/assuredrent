<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('property_engagements', function (Blueprint $table) {
            $table->engine = 'MyISAM';
            $table->bigIncrements('id');
            $table->unsignedBigInteger('property_id'); // properties.id
            $table->unsignedBigInteger('user_id');     // users.id (tenant)
            $table->unsignedInteger('num_of_clicks')->default(0);
            $table->unsignedInteger('unique_clicks')->default(0);
            $table->timestamps();

            $table->unique(['property_id','user_id']);
            $table->index(['property_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('property_engagements');
    }
};

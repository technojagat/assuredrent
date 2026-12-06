<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('country')->change();
            $table->unsignedBigInteger('province')->change();
            $table->unsignedBigInteger('city')->change();

            // Optional: add foreign key constraints
            $table->foreign('country')->references('id')->on('countries')->onDelete('set null');
            $table->foreign('province')->references('id')->on('provinces')->onDelete('set null');
            $table->foreign('city')->references('id')->on('cities')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('country')->change();
            $table->string('province')->change();
            $table->string('city')->change();

            $table->dropForeign(['country']);
            $table->dropForeign(['province']);
            $table->dropForeign(['city']);
        });
    }
};


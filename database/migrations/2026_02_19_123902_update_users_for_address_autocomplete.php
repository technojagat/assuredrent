<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add address search column
            $table->string('user_address')->nullable()->after('last_name');
            
            // Change location columns from integer IDs to text
            $table->string('country')->change();
            $table->string('province')->change();
            $table->string('city')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('user_address');
            
            // Revert back to integer - NOTE: This may fail if you have non-numeric data
            $table->integer('country')->change();
            $table->integer('province')->change();
            $table->integer('city')->change();
        });
    }
};
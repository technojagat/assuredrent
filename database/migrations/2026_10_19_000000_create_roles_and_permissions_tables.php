<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 19-10-26: role-based access to the admin panel.
 *
 *  - roles            system roles that can use the admin panel ("admin" = Super Admin, locked; plus any the admin adds).
 *                     users.role holds roles.name. tenant / landlord are platform roles and are not stored here.
 *  - permissions      one row per named admin route (filled by App\Support\AdminAccess::sync()), grouped by sidebar menu
 *  - permission_role  which routes each role may open; Super Admin needs no rows -- it is always allowed everything
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name', 50)->unique();          // slug stored in users.role
                $table->string('display_name', 100);
                $table->string('description', 255)->nullable();
                $table->boolean('is_locked')->default(false);  // Super Admin: cannot be edited or deleted
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('route_name', 150)->unique();
                $table->string('menu', 100);                   // sidebar menu the route belongs to
                $table->string('label', 191);                  // readable name of the page / action
                $table->unsignedSmallInteger('sort')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('permission_role')) {
            Schema::create('permission_role', function (Blueprint $table) {
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $table->primary(['role_id', 'permission_id']);
            });
        }

        DB::table('roles')->updateOrInsert(
            ['name' => 'admin'],
            ['display_name' => 'Super Admin', 'description' => 'Full access to every admin page. Cannot be edited or deleted.',
             'is_locked' => true, 'created_at' => now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};

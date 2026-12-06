<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * add/update by tanmay das 19-10-26: users.role was enum('admin','landlord','tenant'), so a user could not be given a
 * new system role from the `roles` table (MySQL rejects the value: "Data truncated for column 'role'").
 * Widened to VARCHAR(50) (= roles.name). Raw MODIFY keeps nullability, the 'tenant' default and the collation;
 * every existing value is one of the three enum strings, so no data changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return; // MODIFY is MySQL/MariaDB syntax; other drivers (e.g. the SQLite test DB) have no enum to widen
        }
        DB::statement("ALTER TABLE `users` MODIFY `role` VARCHAR(50) COLLATE utf8mb4_unicode_ci NULL DEFAULT 'tenant'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        // Only safe once no user holds a system role any more.
        $other = DB::table('users')->whereNotIn('role', ['admin', 'landlord', 'tenant'])->whereNotNull('role')->count();
        if ($other > 0) {
            throw new RuntimeException("{$other} user(s) still have a system role; move them to admin/landlord/tenant first.");
        }
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admin','landlord','tenant') COLLATE utf8mb4_unicode_ci NULL DEFAULT 'tenant'");
    }
};

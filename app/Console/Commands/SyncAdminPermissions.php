<?php

namespace App\Console\Commands;

use App\Support\AdminAccess;
use Illuminate\Console\Command;

/** add/update by tanmay das 19-10-26: write every named admin route to `permissions` (also runs when Roles & Permissions opens). */
class SyncAdminPermissions extends Command
{
    protected $signature = 'permissions:sync';

    protected $description = 'Sync admin routes into the permissions table used by roles';

    public function handle(): int
    {
        [$added, $removed] = AdminAccess::sync();
        $this->info("Admin permissions synced: {$added} added, {$removed} removed, " . \App\Models\Permission::count() . ' total.');

        return self::SUCCESS;
    }
}

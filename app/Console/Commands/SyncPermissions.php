<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SyncPermissions extends Command
{
    protected $signature   = 'permissions:sync';
    protected $description = 'Sync permissions from config/permissions.php to the database';

    public function handle(): void
    {
        // Clear Spatie permission cache
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $config  = array_merge(
            config('permissions', []),
            config('finance_permissions', [])
        );
        $synced  = 0;
        $new     = 0;

        foreach ($config as $module => $actions) {
            foreach ($actions as $action) {
                $name = "{$module}.{$action}";

                $permission = Permission::firstOrCreate(
                    ['name' => $name, 'guard_name' => 'web']
                );

                if ($permission->wasRecentlyCreated) {
                    $new++;
                    $this->line("  <fg=green>NEW</> {$name}");
                }

                $synced++;
            }
        }

        // Give super-admin role ALL permissions
        $superAdmin = Role::firstOrCreate(
            ['name' => 'super-admin', 'guard_name' => 'web']
        );
        $superAdmin->syncPermissions(Permission::all());
        $this->line("  <fg=yellow>Super Admin</> synced with all permissions.");

        $this->info("✅ Synced {$synced} permissions ({$new} new).");
    }
}

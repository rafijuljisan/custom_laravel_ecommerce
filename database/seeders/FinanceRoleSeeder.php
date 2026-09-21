<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class FinanceRoleSeeder extends Seeder
{
    /**
     * Creates the Owner and Accountant roles with sensible defaults.
     * Existing roles are left untouched so changes made in the Roles screen
     * are never overwritten. Adjust them there afterwards.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Make sure every finance permission exists (works even before permissions:sync).
        $all = [];
        foreach (config('finance_permissions') as $module => $actions) {
            foreach ($actions as $action) {
                $name = "{$module}.{$action}";
                Permission::findOrCreate($name, 'web');
                $all[] = $name;
            }
        }

        $p = fn (string $module, array $actions) => array_map(fn ($a) => "{$module}.{$a}", $actions);

        $matrix = [
            'owner' => $all,

            'accountant' => array_merge(
                $p('finance_dashboard', ['view']),
                $p('finance_accounts', ['view', 'create', 'edit', 'archive']),
                $p('finance_categories', ['view', 'create', 'edit', 'archive']),
                $p('finance_periods', ['view', 'create', 'close']),
                $p('finance_ledger', ['view', 'adjust', 'reverse']),
                $p('finance_settings', ['view']),
                $p('finance_sensitive', ['view_cost', 'view_profit']),
                $p('finance_expenses', ['view', 'create', 'edit', 'void']),
                $p('finance_vendors', ['view', 'create', 'edit', 'archive']),
                $p('finance_transfers', ['view', 'create', 'reverse']),
                $p('finance_recurring', ['view', 'create', 'edit']),
            ),

            'manager' => array_merge(
                $p('finance_dashboard', ['view']),
                $p('finance_accounts', ['view']),
                $p('finance_categories', ['view']),
                $p('finance_periods', ['view']),
                $p('finance_ledger', ['view']),
                $p('finance_expenses', ['view', 'create']),
                $p('finance_vendors', ['view']),
            ),
        ];

        foreach ($matrix as $roleName => $permissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

            if ($role->wasRecentlyCreated || $role->permissions()->count() === 0) {
                $role->syncPermissions($permissions);
                $this->command?->info("Role [{$roleName}] configured with " . count($permissions) . ' finance permissions.');
            } else {
                // Existing role: only add permissions it doesn't have yet, never remove.
                $role->givePermissionTo($permissions);
                $this->command?->line("Role [{$roleName}] exists, missing finance permissions added.");
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}

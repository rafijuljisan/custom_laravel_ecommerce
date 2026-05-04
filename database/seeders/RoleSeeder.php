<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Clear cache
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Sync all permissions first
        Artisan::call('permissions:sync');
        $this->command->info(Artisan::output());

        // Create roles
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $manager    = Role::firstOrCreate(['name' => 'manager',     'guard_name' => 'web']);
        $staff      = Role::firstOrCreate(['name' => 'staff',       'guard_name' => 'web']);

        // Super admin already gets all in sync command

        // Manager: everything except roles & settings
        $managerPermissions = Permission::whereNotIn(
            'name', Permission::where('name', 'like', 'roles.%')
                              ->orWhere('name', 'like', 'settings.%')
                              ->pluck('name')
                              ->toArray()
        )->pluck('name')->toArray();
        $manager->syncPermissions($managerPermissions);

        // Staff: view only
        $staffPermissions = Permission::where('name', 'like', '%.view')->pluck('name')->toArray();
        $staff->syncPermissions($staffPermissions);

        // Assign super-admin role to admin users
        User::where('is_admin', true)->each(function ($user) use ($superAdmin) {
            $user->assignRole($superAdmin);
        });

        $this->command->info('✅ Roles seeded!');
        $this->command->table(
            ['Role', 'Permissions Count'],
            [
                ['super-admin', Permission::count()],
                ['manager',     $manager->permissions()->count()],
                ['staff',       $staff->permissions()->count()],
            ]
        );
    }
}

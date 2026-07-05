<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create Roles
        $admin = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $staff = Role::firstOrCreate(['slug' => 'staff'], ['name' => 'Staff']);
        $user = Role::firstOrCreate(['slug' => 'user'], ['name' => 'User']);

        // 2. Create Permissions
        $permissionsList = [
            ['slug' => 'blood-bags.manage', 'name' => 'Manage Blood Bags'],
            ['slug' => 'blood-bags.view', 'name' => 'View Blood Bags'],
            ['slug' => 'temperature-logs.view', 'name' => 'View Temperature Logs'],
            ['slug' => 'users.manage', 'name' => 'Manage Users'],
        ];

        $permissions = [];
        foreach ($permissionsList as $p) {
            $permissions[$p['slug']] = Permission::firstOrCreate(['slug' => $p['slug']], ['name' => $p['name']]);
        }

        // 3. Attach Permissions to Roles
        // Admin gets all permissions
        $admin->permissions()->sync(array_values(array_map(fn($p) => $p->id, $permissions)));

        // Staff gets manage/view blood bags and temperature logs
        $staff->permissions()->sync([
            $permissions['blood-bags.manage']->id,
            $permissions['blood-bags.view']->id,
            $permissions['temperature-logs.view']->id,
        ]);

        // Monitoring user only gets view permissions
        $user->permissions()->sync([
            $permissions['blood-bags.view']->id,
            $permissions['temperature-logs.view']->id,
        ]);
    }
}

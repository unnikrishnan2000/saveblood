<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Roles and Permissions
        $this->call(RoleSeeder::class);

        // // 2. Seed Admin User
        // $adminUser = User::firstOrCreate(
        //     ['email' => 'admin@saveblood.com'],
        //     [
        //         'name' => 'admin',
        //         'password' => bcrypt('123456'),
        //     ]
        // );
        // $adminUser->roles()->sync([Role::where('slug', 'admin')->first()->id]);

        // // 3. Seed Staff User
        // $staffUser = User::firstOrCreate(
        //     ['email' => 'staff@saveblood.com'],
        //     [
        //         'name' => 'admin',
        //         'password' => bcrypt('123456'),
        //     ]
        // );
        // $staffUser->roles()->sync([Role::where('slug', 'staff')->first()->id]);

        // // 4. Seed Monitoring User
        // $monitorUser = User::firstOrCreate(
        //     ['email' => 'monitor@saveblood.com'],
        //     [
        //         'name' => 'user',
        //         'password' => bcrypt('123456'),
        //     ]
        // );
        // $monitorUser->roles()->sync([Role::where('slug', 'user')->first()->id]);
    }
}

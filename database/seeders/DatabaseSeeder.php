<?php

namespace Database\Seeders;

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Local development data only. Production data comes from deploy operations. */
    public function run(): void
    {
        SyncRolesAndPermissions::run();

        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Super Admin', 'password' => 'password', 'locale' => 'en'],
        )->assignRole(Role::SuperAdmin);
    }
}

<?php

namespace Database\Seeders;

use App\Actions\Users\AssignRoleAndStores;
use App\Enums\Locale;
use App\Enums\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * One account per role for local testing. Every password is "password".
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $stores = Store::query()->orderBy('id')->pluck('id', 'name');

        $users = [
            ['admin@example.com', 'Super Admin', Locale::English, Role::SuperAdmin, []],
            ['manager@example.com', 'Marie Gestionnaire', Locale::French, Role::Manager, ['DQ Laval', 'DQ Montréal Plateau']],
            ['manager2@example.com', 'Mark Manager', Locale::English, Role::Manager, ['DQ Longueuil']],
            ['staff@example.com', 'Sam Comptoir', Locale::French, Role::StoreStaff, ['DQ Laval']],
            ['staff2@example.com', 'Sophie Counter', Locale::English, Role::StoreStaff, ['DQ Longueuil']],
        ];

        foreach ($users as [$email, $name, $locale, $role, $storeNames]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'password', 'locale' => $locale],
            );

            AssignRoleAndStores::run($user, $role, $stores->only($storeNames)->values()->all());
        }
    }
}

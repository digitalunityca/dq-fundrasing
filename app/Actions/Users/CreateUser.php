<?php

namespace App\Actions\Users;

use App\Actions\Users\Concerns\ValidatesUserData;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

class CreateUser
{
    use AsAction, ValidatesUserData;

    /**
     * @param  array{name: string, email: string, password: string, locale: string, role: Role|string, stores?: list<int|string>}  $data
     */
    public function handle(array $data): User
    {
        $data = $this->validateUserData($data);

        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'locale' => $data['locale'],
            ]);

            $role = $data['role'] instanceof Role ? $data['role'] : Role::from($data['role']);

            return AssignRoleAndStores::run($user, $role, $data['stores'] ?? []);
        });
    }
}

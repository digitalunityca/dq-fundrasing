<?php

namespace App\Actions\Users;

use App\Actions\Users\Concerns\ValidatesUserData;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

class UpdateUser
{
    use AsAction, ValidatesUserData;

    /**
     * A blank password keeps the current one.
     *
     * @param  array{name: string, email: string, password?: ?string, locale: string, role: Role|string, stores?: list<int|string>}  $data
     */
    public function handle(User $user, array $data): User
    {
        $data = $this->validateUserData($data, $user);

        return DB::transaction(function () use ($user, $data): User {
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'locale' => $data['locale'],
            ]);

            if (filled($data['password'] ?? null)) {
                $user->password = $data['password'];
            }

            $user->save();

            $role = $data['role'] instanceof Role ? $data['role'] : Role::from($data['role']);

            return AssignRoleAndStores::run($user, $role, $data['stores'] ?? []);
        });
    }
}

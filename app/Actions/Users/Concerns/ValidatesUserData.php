<?php

namespace App\Actions\Users\Concerns;

use App\Enums\Locale;
use App\Enums\Role;
use App\Models\User;
use App\Rules\ExistingEmailDomain;
use App\Rules\PersonName;
use App\Rules\UniqueUserEmail;
use App\Support\Text;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

trait ValidatesUserData
{
    /**
     * Validates the account fields of a new user, or of $user when editing
     * (where a blank password keeps the current one).
     *
     * Returns the data with the email normalized (trimmed, lowercase).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function validateUserData(array $data, ?User $user = null): array
    {
        $data['email'] = Text::email($data['email'] ?? null);

        Validator::make($data, [
            'name' => ['required', 'string', 'max:255', new PersonName],
            'email' => ['required', 'string', 'email', 'max:255', new ExistingEmailDomain, new UniqueUserEmail($user)],
            'password' => [$user === null ? 'required' : 'nullable', 'string', Password::default()],
            'locale' => ['required', Rule::enum(Locale::class)],
            'role' => ['required', Rule::enum(Role::class)],
        ])->validate();

        return $data;
    }
}

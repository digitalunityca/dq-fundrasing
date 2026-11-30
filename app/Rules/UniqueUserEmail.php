<?php

namespace App\Rules;

use App\Models\User;
use App\Support\Text;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Emails are unique whatever their case. An archived (soft-deleted) user
 * still owns their email, so the message points to restoring them rather
 * than creating a duplicate account.
 */
class UniqueUserEmail implements ValidationRule
{
    public function __construct(private readonly ?User $ignore = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $existing = User::withTrashed()
            ->where('email', Text::email((string) $value))
            ->when($this->ignore?->exists, fn ($query) => $query->whereKeyNot($this->ignore->getKey()))
            ->first();

        if ($existing === null) {
            return;
        }

        $fail($existing->trashed()
            ? __('An archived user already has this email. Restore that user instead.')
            : __('Another user already has this email.'));
    }
}

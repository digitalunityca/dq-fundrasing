<?php

namespace App\Rules;

use App\Support\Text;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * A name must differ from the other names of the same list (e.g. the
 * sizes of one category), ignoring case, accents, extra spaces and
 * apostrophe style: "8 po rond" and "8 PO  Rond" are the same size.
 */
class DistinctName implements ValidationRule
{
    /** @param  iterable<mixed>  $otherNames  the names of the other items, not this one */
    public function __construct(
        private readonly iterable $otherNames,
        private readonly ?string $message = null,
    ) {}

    public static function key(mixed $name): string
    {
        return Str::lower(Str::ascii((string) Text::name((string) $name)));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        foreach ($this->otherNames as $other) {
            if (filled($other) && self::key($other) === self::key($value)) {
                $fail($this->message ?? __('This name is used twice.'));

                return;
            }
        }
    }
}

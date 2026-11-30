<?php

use App\Rules\PersonName;
use App\Rules\PhoneNumber;
use Illuminate\Support\Facades\Validator;

function passes(object $rule, string $value): bool
{
    return Validator::make(['field' => $value], ['field' => [$rule]])->passes();
}

it('accepts names with accents, apostrophes and hyphens', function (string $name) {
    expect(passes(new PersonName, $name))->toBeTrue();
})->with(['Hélène Gagné', "Marie-Ève O'Neil", 'Josée D’Amour', 'Nguyễn Văn An', 'J. R. Côté', 'Zoë Müller']);

it('refuses names with digits or symbols', function (string $name) {
    expect(passes(new PersonName, $name))->toBeFalse();
})->with(['Bob123', '<script>', '@marie', '- Marie', 'Jean_Paul']);

it('accepts phone numbers as people write them in Quebec', function (string $phone) {
    expect(passes(new PhoneNumber, $phone))->toBeTrue();
})->with(['514-555-0123', '(450) 555 0123', '+1 514 555 0123', '514.555.0123', '514-555-0123 poste 12', '450 555-0123 ext. 4', '5145550123x99']);

it('refuses incomplete or invalid phone numbers', function (string $phone) {
    expect(passes(new PhoneNumber, $phone))->toBeFalse();
})->with(['555-0123', 'not a phone', '514-555-0123-4567-8901', '514/555/0123']);

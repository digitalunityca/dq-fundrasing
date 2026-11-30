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

it('accepts ten-digit numbers as the phone mask types them', function (string $phone) {
    expect(passes(new PhoneNumber, $phone))->toBeTrue();
})->with(['(514) 555-0123', '514-555-0123', '+1 450 555 0123', '4505550123', '1-819-555-0123', '(212) 555-0123']);

it('refuses numbers that are not ten digits', function (string $phone) {
    expect(passes(new PhoneNumber, $phone))->toBeFalse();
})->with([
    'too short' => '(514) 555-01',
    'too long' => '(514) 555-01234',
    'extension' => '514-555-0123 poste 12',
    'letters' => 'not a phone',
]);

it('explains the expected phone format', function () {
    $validator = Validator::make(['phone' => '555-0123'], ['phone' => [new PhoneNumber]]);

    expect($validator->errors()->first('phone'))->toBe('Entrez un numéro de téléphone valide à 10 chiffres.');
});

it('accepts emails whose domain exists', function () {
    expect(Validator::make(['email' => 'marie@example.com'], ['email' => 'email:rfc,dns'])->passes())->toBeTrue();
});

it('refuses emails whose domain does not exist', function () {
    $validator = Validator::make(['email' => 'marie@nowhere.invalid'], ['email' => 'email:rfc,dns']);

    expect($validator->errors()->first('email'))->toBe('Entrez une adresse courriel valide dont le domaine existe.');
});

<?php

use App\Rules\CanadianPhoneNumber;
use App\Rules\ExistingEmailDomain;
use App\Rules\PersonName;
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

it('accepts ten-digit Canadian numbers as the phone mask types them', function (string $phone) {
    expect(passes(new CanadianPhoneNumber, $phone))->toBeTrue();
})->with(['(514) 555-0123', '514-555-0123', '+1 450 555 0123', '4505550123', '1-819-555-0123', '(867) 555-0123', '(942) 555-0123']);

it('refuses numbers outside Canada or not ten digits', function (string $phone) {
    expect(passes(new CanadianPhoneNumber, $phone))->toBeFalse();
})->with([
    'US area code' => '(212) 555-0123',
    'toll-free' => '(800) 555-0123',
    'too short' => '(514) 555-01',
    'extension' => '514-555-0123 poste 12',
    'area code starting with 0' => '(014) 555-0123',
    'exchange starting with 1' => '(514) 155-0123',
    'letters' => 'not a phone',
]);

it('explains the expected phone format', function () {
    $validator = Validator::make(['phone' => '(212) 555-0123'], ['phone' => [new CanadianPhoneNumber]]);

    expect($validator->errors()->first('phone'))->toBe('Entrez un numéro de téléphone canadien valide.');
});

it('accepts emails whose domain exists', function () {
    expect(passes(new ExistingEmailDomain, 'marie@example.com'))->toBeTrue();
});

it('refuses emails whose domain does not exist', function () {
    $validator = Validator::make(['email' => 'marie@nowhere.invalid'], ['email' => [new ExistingEmailDomain]]);

    expect($validator->errors()->first('email'))->toBe("Le domaine de ce courriel n'existe pas.");
});

it('leaves malformed emails to the email rule', function () {
    expect(passes(new ExistingEmailDomain, 'not-an-email'))->toBeTrue();
});

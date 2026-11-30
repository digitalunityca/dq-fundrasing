<?php

use App\Support\Text;

it('cleans names without touching accents', function (?string $typed, ?string $stored) {
    expect(Text::name($typed))->toBe($stored);
})->with([
    'extra spaces' => ['  École   Saint-Martin ', 'École Saint-Martin'],
    'curly apostrophe' => ['École Pierre-D’Iberville', "École Pierre-D'Iberville"],
    'accents kept' => ['Hélène Gagné', 'Hélène Gagné'],
    'blank' => ['   ', null],
    'null' => [null, null],
]);

it('lowercases and trims emails', function () {
    expect(Text::email('  Marie.Tremblay@Example.COM '))->toBe('marie.tremblay@example.com')
        ->and(Text::email(''))->toBeNull();
});

it('stores ten-digit phone numbers the way the admin mask shows them', function (?string $typed, ?string $stored) {
    expect(Text::phone($typed))->toBe($stored);
})->with([
    'dashes' => ['514-555-0123', '(514) 555-0123'],
    'masked' => ['(450) 555-0123', '(450) 555-0123'],
    'digits only' => ['4505550123', '(450) 555-0123'],
    'country code' => ['+1 514 555 0123', '(514) 555-0123'],
    'not ten digits' => [' 555-01 ', '555-01'],
    'blank' => ['  ', null],
]);

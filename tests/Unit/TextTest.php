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

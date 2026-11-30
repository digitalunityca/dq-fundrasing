<?php

use App\Support\Money;

it('reads a price typed with a comma or a dot', function (mixed $typed, ?int $cents) {
    expect(Money::toCents($typed))->toBe($cents);
})->with([
    ['39,99', 3999],
    ['39.99', 3999],
    [' 1 039,50 $ ', 103950],
    ['abc', null],
    ['', null],
]);

it('formats cents for each language', function () {
    expect(Money::format(103950, 'fr'))->toBe("1\u{00A0}039,50\u{00A0}$")
        ->and(Money::format(103950, 'en'))->toBe('$1,039.50')
        ->and(Money::toDollars(3999, 'fr'))->toBe('39,99')
        ->and(Money::toDollars(3999, 'en'))->toBe('39.99');
});

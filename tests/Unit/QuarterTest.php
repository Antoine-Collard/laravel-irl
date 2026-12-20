<?php

use AntoineCollard\LaravelIrl\Quarter;

it('reads the INSEE, English and French notations', function (string $input) {
    expect((string) Quarter::parse($input))->toBe('2025-Q2');
})->with(['2025-Q2', '2025Q2', 'q2 2025', 'T2 2025', ' t2-2025 ']);

it('rejects what is not a quarter', function (string $input) {
    Quarter::parse($input);
})->throws(InvalidArgumentException::class)->with(['2025-Q5', 'Q0 2025', '2025', 'second quarter']);

it('moves across years', function () {
    expect((string) Quarter::of(2025, 1)->previous())->toBe('2024-Q4')
        ->and((string) Quarter::of(2025, 4)->next())->toBe('2026-Q1')
        ->and((string) Quarter::of(2025, 2)->oneYearBefore())->toBe('2024-Q2');
});

it('orders quarters', function () {
    expect(Quarter::of(2022, 2)->isBefore(Quarter::of(2022, 3)))->toBeTrue()
        ->and(Quarter::of(2023, 1)->isBefore(Quarter::of(2022, 4)))->toBeFalse()
        ->and(Quarter::of(2024, 3)->equals(Quarter::parse('T3 2024')))->toBeTrue();
});

it('writes the French label used in leases', function () {
    expect(Quarter::of(2026, 3)->toFrench())->toBe('T3 2026');
});

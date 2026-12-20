<?php

use AntoineCollard\LaravelIrl\Exceptions\InvalidAmount;
use AntoineCollard\LaravelIrl\IndexValue;
use AntoineCollard\LaravelIrl\Quarter;
use AntoineCollard\LaravelIrl\Revision\RevisedRent;
use AntoineCollard\LaravelIrl\Territory;

function irl(string $quarter, string $value): IndexValue
{
    return IndexValue::of(Quarter::parse($quarter), Territory::Mainland, $value);
}

it('revises a rent with the official formula', function () {
    $revision = RevisedRent::calculate('850', irl('2024-Q4', '144.64'), irl('2025-Q4', '145.78'));

    expect($revision->currentRent)->toBe('850.00')
        ->and($revision->revisedRent)->toBe('856.70')
        ->and($revision->exactRevisedRent)->toBe('856.6993915929')
        ->and($revision->increase)->toBe('6.70')
        ->and($revision->indexChange())->toBe('0.79');
});

it('rounds half up to the cent', function () {
    $revision = RevisedRent::calculate('10.01', irl('2024-Q1', '2.00'), irl('2025-Q1', '1.00'));

    expect($revision->exactRevisedRent)->toBe('5.0050000000')
        ->and($revision->revisedRent)->toBe('5.01');
});

it('accepts French decimal commas and spaces', function () {
    $revision = RevisedRent::calculate('1 000,00', irl('2024-Q2', '145,17'), irl('2025-Q2', '146,68'));

    expect($revision->revisedRent)->toBe('1010.40');
});

it('lowers the rent when the index falls', function () {
    $revision = RevisedRent::calculate('1000', irl('2025-Q2', '146.68'), irl('2025-Q3', '145.77'));

    expect($revision->revisedRent)->toBe('993.80')
        ->and($revision->increase)->toBe('-6.20')
        ->and($revision->indexChange())->toBe('-0.62');
});

it('refuses amounts it cannot trust', function (string $rent) {
    RevisedRent::calculate($rent, irl('2024-Q4', '144.64'), irl('2025-Q4', '145.78'));
})->throws(InvalidAmount::class)->with(['', 'abc', '-850', '850.123', '0', '1e3']);

it('exports every figure as a string', function () {
    expect(RevisedRent::calculate('850', irl('2024-Q4', '144.64'), irl('2025-Q4', '145.78'))->toArray())->toBe([
        'current_rent' => '850.00',
        'revised_rent' => '856.70',
        'exact_revised_rent' => '856.6993915929',
        'increase' => '6.70',
        'base_index' => ['quarter' => '2024-Q4', 'territory' => 'mainland', 'value' => '144.64'],
        'new_index' => ['quarter' => '2025-Q4', 'territory' => 'mainland', 'value' => '145.78'],
        'index_change' => '0.79',
    ]);
});

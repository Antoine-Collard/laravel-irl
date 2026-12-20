<?php

use AntoineCollard\LaravelIrl\Quarter;
use AntoineCollard\LaravelIrl\Territory;

it('finds the territory of a postal code', function (string $postalCode, ?Territory $territory) {
    expect(Territory::tryFromPostalCode($postalCode))->toBe($territory);
})->with([
    'Paris' => ['75011', Territory::Mainland],
    'Gard' => ['30290', Territory::Mainland],
    'Ajaccio' => ['20000', Territory::Corsica],
    'Bastia' => ['20200', Territory::Corsica],
    'Guadeloupe' => ['97100', Territory::Overseas],
    'Martinique' => ['97200', Territory::Overseas],
    'Guyane' => ['97300', Territory::Overseas],
    'La Réunion' => ['97400', Territory::Overseas],
    'Mayotte' => ['97600', Territory::Overseas],
    'with a space' => ['97 400', Territory::Overseas],
    'Saint-Barthélemy' => ['97133', null],
    'Saint-Martin' => ['97150', null],
    'Saint-Pierre-et-Miquelon' => ['97500', null],
    'Polynésie' => ['98714', null],
    'Monaco' => ['98000', null],
    'too short' => ['7501', null],
]);

it('uses the mainland series before Corsica and overseas had their own', function () {
    expect(Territory::Corsica->seriesFor(Quarter::of(2022, 2)))->toBe(Territory::Mainland)
        ->and(Territory::Corsica->seriesFor(Quarter::of(2022, 3)))->toBe(Territory::Corsica)
        ->and(Territory::Overseas->seriesFor(Quarter::of(2021, 4)))->toBe(Territory::Mainland)
        ->and(Territory::Mainland->seriesFor(Quarter::of(2010, 1)))->toBe(Territory::Mainland);
});

it('knows when the F and G freeze started', function () {
    expect(Territory::Mainland->energyFreezeStartsOn()->format('Y-m-d'))->toBe('2022-08-24')
        ->and(Territory::Corsica->energyFreezeStartsOn()->format('Y-m-d'))->toBe('2022-08-24')
        ->and(Territory::Overseas->energyFreezeStartsOn()->format('Y-m-d'))->toBe('2024-07-01');
});

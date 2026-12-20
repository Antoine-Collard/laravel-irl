<?php

use AntoineCollard\LaravelIrl\Exceptions\InseeUnavailable;
use AntoineCollard\LaravelIrl\Insee\SdmxParser;
use AntoineCollard\LaravelIrl\Quarter;
use AntoineCollard\LaravelIrl\Territory;

it('reads a real INSEE response', function () {
    $series = (new SdmxParser)->parse(inseeFixture('001515333'), Territory::Mainland);

    expect($series)->toHaveCount(15)
        ->and((string) $series->values[0]->quarter)->toBe('2023-Q1')
        ->and($series->latest()?->value)->toBe('148.06')
        ->and($series->find(Quarter::of(2026, 1))?->value)->toBe('146.60')
        ->and($series->find(Quarter::of(2020, 1)))->toBeNull();
});

it('keeps each territory apart', function () {
    $series = (new SdmxParser)->parse(inseeFixture('010760507'), Territory::Corsica);

    expect($series->find(Quarter::of(2025, 2))?->value)->toBe('144.56')
        ->and($series->latest()?->territory)->toBe(Territory::Corsica);
});

it('refuses a response for another series', function () {
    (new SdmxParser)->parse(inseeFixture('001515333'), Territory::Overseas);
})->throws(InseeUnavailable::class, 'series 010760509 has no observation');

it('refuses what is not XML', function () {
    (new SdmxParser)->parse('<html>Service indisponible', Territory::Mainland);
})->throws(InseeUnavailable::class);

it('skips missing observations', function () {
    $xml = '<?xml version="1.0"?><m:Data xmlns:m="urn:x"><Series IDBANK="001515333"><Obs TIME_PERIOD="2025-Q1" OBS_VALUE="NaN"/><Obs TIME_PERIOD="2025-Q2" OBS_VALUE="146.68"/></Series></m:Data>';

    expect((new SdmxParser)->parse($xml, Territory::Mainland))->toHaveCount(1);
});

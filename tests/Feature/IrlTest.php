<?php

use AntoineCollard\LaravelIrl\Exceptions\IndexNotPublished;
use AntoineCollard\LaravelIrl\Exceptions\InseeUnavailable;
use AntoineCollard\LaravelIrl\Facades\Irl;
use AntoineCollard\LaravelIrl\Insee\InseeClient;
use AntoineCollard\LaravelIrl\Irl as IrlService;
use AntoineCollard\LaravelIrl\Territory;
use Illuminate\Support\Facades\Http;

it('returns the IRL of a quarter', function () {
    $this->fakeInsee();

    expect(Irl::value('2025-Q2')->value)->toBe('146.68')
        ->and(Irl::value('T2 2025', Territory::Corsica)->value)->toBe('144.56')
        ->and(Irl::value('2025-Q2', Territory::Overseas)->value)->toBe('145.27');
});

it('returns the latest IRL', function () {
    $this->fakeInsee();

    expect((string) Irl::latest()->quarter)->toBe('2026-Q3')
        ->and(Irl::latest()->value)->toBe('148.06');
});

it('revises a rent against the same quarter one year earlier', function () {
    $this->fakeInsee();

    $revision = Irl::revise('1000', '2025-Q2');

    expect($revision->revisedRent)->toBe('1010.40')
        ->and((string) $revision->baseIndex->quarter)->toBe('2024-Q2')
        ->and($revision->indexChange())->toBe('1.04');
});

it('uses the Corsican index in Corsica', function () {
    $this->fakeInsee();

    expect(Irl::revise('1000', '2025-Q2', Territory::Corsica)->revisedRent)->toBe('1010.41');
});

it('revises between two explicit quarters', function () {
    $this->fakeInsee();

    expect(Irl::reviseBetween('850', '2024-Q4', '2025-Q4')->revisedRent)->toBe('856.70');
});

it('reads the mainland series for quarters before 2022-Q3', function () {
    Http::fake(fn ($request) => Http::response(
        '<?xml version="1.0"?><m:Data xmlns:m="urn:x"><Series IDBANK="001515333"><Obs TIME_PERIOD="2022-Q2" OBS_VALUE="135.84"/></Series></m:Data>',
    ));

    expect(Irl::value('2022-Q2', Territory::Overseas)->value)->toBe('135.84');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'SERIES_BDM/001515333'));
});

it('says when a quarter is not published yet', function () {
    $this->fakeInsee();

    Irl::value('2027-Q1');
})->throws(IndexNotPublished::class, 'INSEE has not published the IRL of 2027-Q1');

it('asks INSEE once a day per series', function () {
    $this->fakeInsee();

    Irl::value('2025-Q2');
    Irl::value('2025-Q3');
    Irl::latest();
    Irl::value('2025-Q3', Territory::Corsica);

    Http::assertSentCount(2);
});

it('can work without cache', function () {
    $this->fakeInsee();

    config()->set('irl.cache_seconds', 0);
    app()->forgetInstance(InseeClient::class);
    app()->forgetInstance(IrlService::class);
    Irl::clearResolvedInstances();

    Irl::value('2025-Q2');
    Irl::value('2025-Q3');

    Http::assertSentCount(2);
});

it('reports INSEE errors without caching them', function () {
    Http::fake(['*' => Http::sequence()->push('Bad gateway', 502)->push(inseeFixture('001515333'))]);

    expect(fn () => Irl::latest())->toThrow(InseeUnavailable::class);
    expect(Irl::latest()->value)->toBe('148.06');
});

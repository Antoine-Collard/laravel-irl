<?php

namespace AntoineCollard\LaravelIrl\Tests;

use AntoineCollard\LaravelIrl\IrlServiceProvider;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    protected function getPackageProviders($app): array
    {
        return [IrlServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('cache.default', 'array');
    }

    protected function fakeInsee(): void
    {
        Http::fake(function ($request) {
            preg_match('#SERIES_BDM/(\d+)#', $request->url(), $matches);

            return Http::response(inseeFixture($matches[1]), 200, ['Content-Type' => 'application/xml']);
        });
    }
}

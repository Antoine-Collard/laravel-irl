<?php

namespace AntoineCollard\LaravelIrl\Insee;

use AntoineCollard\LaravelIrl\Exceptions\InseeUnavailable;
use AntoineCollard\LaravelIrl\IndexSeries;
use AntoineCollard\LaravelIrl\Territory;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\RequestException;

/**
 * Fetches the IRL series from the INSEE BDM SDMX API and caches them.
 */
final class InseeClient
{
    public function __construct(
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly SdmxParser $parser,
        private readonly string $baseUrl,
        private readonly int $timeout,
        private readonly int $cacheSeconds,
    ) {}

    public function series(Territory $territory): IndexSeries
    {
        if ($this->cacheSeconds <= 0) {
            return $this->download($territory);
        }

        $series = $this->cache->remember(
            $this->cacheKey($territory),
            $this->cacheSeconds,
            fn (): IndexSeries => $this->download($territory),
        );

        if ($series instanceof IndexSeries) {
            return $series;
        }

        // An entry this package did not write: replace it.
        $series = $this->download($territory);
        $this->cache->put($this->cacheKey($territory), $series, $this->cacheSeconds);

        return $series;
    }

    public function forget(Territory $territory): void
    {
        $this->cache->forget($this->cacheKey($territory));
    }

    private function download(Territory $territory): IndexSeries
    {
        $url = rtrim($this->baseUrl, '/').'/'.$territory->seriesId();

        try {
            $xml = $this->http
                ->timeout($this->timeout)
                ->accept('application/xml')
                ->get($url, [
                    'startPeriod' => (string) $territory->ownSeriesStartsAt(),
                    'detail' => 'dataonly',
                ])
                ->throw()
                ->body();
        } catch (ConnectionException|RequestException $exception) {
            throw InseeUnavailable::because($exception->getMessage(), $exception);
        }

        return $this->parser->parse($xml, $territory);
    }

    private function cacheKey(Territory $territory): string
    {
        return "laravel-irl:series:{$territory->seriesId()}";
    }
}

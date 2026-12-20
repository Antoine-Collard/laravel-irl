<?php

/*
 * Reads the three real series from INSEE: the CI fails if the API or its
 * format changes. Run weekly by the "live" job.
 */

use AntoineCollard\LaravelIrl\Insee\SdmxParser;
use AntoineCollard\LaravelIrl\Territory;

require __DIR__.'/../vendor/autoload.php';

$parser = new SdmxParser;

foreach (Territory::cases() as $territory) {
    $url = 'https://bdm.insee.fr/series/sdmx/data/SERIES_BDM/'.$territory->seriesId()
        .'?startPeriod='.$territory->ownSeriesStartsAt().'&detail=dataonly';

    $xml = file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 20]]));

    if ($xml === false) {
        fwrite(STDERR, "Could not read {$url}\n");
        exit(1);
    }

    $latest = $parser->parse($xml, $territory)->latest();

    echo str_pad($territory->value, 10).' '.$latest?->quarter.' '.$latest?->value.PHP_EOL;
}

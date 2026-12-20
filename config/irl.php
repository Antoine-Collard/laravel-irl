<?php

return [

    /*
    |--------------------------------------------------------------------------
    | INSEE BDM SDMX endpoint
    |--------------------------------------------------------------------------
    |
    | Public API of the INSEE macro-economic database. No key is required.
    |
    */

    'base_url' => env('IRL_INSEE_URL', 'https://bdm.insee.fr/series/sdmx/data/SERIES_BDM'),

    'timeout' => (int) env('IRL_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | INSEE publishes a new IRL once a quarter, around the 15th of January,
    | April, July and October. A day of cache is plenty. Set 0 to disable.
    |
    */

    'cache_seconds' => (int) env('IRL_CACHE_SECONDS', 86400),

    'cache_store' => env('IRL_CACHE_STORE'),

];

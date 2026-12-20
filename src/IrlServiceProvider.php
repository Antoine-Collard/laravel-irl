<?php

namespace AntoineCollard\LaravelIrl;

use AntoineCollard\LaravelIrl\Console\ShowIrlCommand;
use AntoineCollard\LaravelIrl\Insee\InseeClient;
use AntoineCollard\LaravelIrl\Insee\SdmxParser;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\ServiceProvider;

final class IrlServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/irl.php', 'irl');

        $this->app->singleton(InseeClient::class, static function (Application $app): InseeClient {
            $config = $app->make(Config::class);
            $store = $config->get('irl.cache_store');

            return new InseeClient(
                http: $app->make(Http::class),
                cache: $app->make(CacheManager::class)->store(is_string($store) && $store !== '' ? $store : null),
                parser: new SdmxParser,
                baseUrl: $config->string('irl.base_url'),
                timeout: $config->integer('irl.timeout'),
                cacheSeconds: $config->integer('irl.cache_seconds'),
            );
        });

        $this->app->singleton(Irl::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/irl.php' => config_path('irl.php'),
            ], 'irl-config');

            $this->commands([ShowIrlCommand::class]);
        }
    }
}

<?php

namespace AntoineCollard\LaravelIrl\Facades;

use AntoineCollard\LaravelIrl\Irl as IrlService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \AntoineCollard\LaravelIrl\IndexValue value(\AntoineCollard\LaravelIrl\Quarter|string $quarter, \AntoineCollard\LaravelIrl\Territory $territory = \AntoineCollard\LaravelIrl\Territory::Mainland)
 * @method static \AntoineCollard\LaravelIrl\IndexValue latest(\AntoineCollard\LaravelIrl\Territory $territory = \AntoineCollard\LaravelIrl\Territory::Mainland)
 * @method static \AntoineCollard\LaravelIrl\IndexSeries series(\AntoineCollard\LaravelIrl\Territory $territory = \AntoineCollard\LaravelIrl\Territory::Mainland)
 * @method static \AntoineCollard\LaravelIrl\Revision\RevisedRent revise(string $currentRent, \AntoineCollard\LaravelIrl\Quarter|string $quarter, \AntoineCollard\LaravelIrl\Territory $territory = \AntoineCollard\LaravelIrl\Territory::Mainland)
 * @method static \AntoineCollard\LaravelIrl\Revision\RevisedRent reviseBetween(string $currentRent, \AntoineCollard\LaravelIrl\Quarter|string $baseQuarter, \AntoineCollard\LaravelIrl\Quarter|string $newQuarter, \AntoineCollard\LaravelIrl\Territory $territory = \AntoineCollard\LaravelIrl\Territory::Mainland)
 *
 * @see IrlService
 */
final class Irl extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return IrlService::class;
    }
}

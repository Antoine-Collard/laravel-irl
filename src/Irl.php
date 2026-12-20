<?php

namespace AntoineCollard\LaravelIrl;

use AntoineCollard\LaravelIrl\Exceptions\IndexNotPublished;
use AntoineCollard\LaravelIrl\Insee\InseeClient;
use AntoineCollard\LaravelIrl\Revision\RevisedRent;

/**
 * Entry point: published IRL values and revised rents.
 */
final class Irl
{
    public function __construct(
        private readonly InseeClient $insee,
    ) {}

    /**
     * The IRL of a quarter. Before 2022-Q3, Corsica and the overseas
     * departments use the mainland index, the only one published then.
     *
     * @throws IndexNotPublished
     */
    public function value(Quarter|string $quarter, Territory $territory = Territory::Mainland): IndexValue
    {
        $quarter = $quarter instanceof Quarter ? $quarter : Quarter::parse($quarter);
        $value = $this->insee->series($territory->seriesFor($quarter))->find($quarter);

        return $value ?? throw IndexNotPublished::for($territory, $quarter);
    }

    /**
     * The last published IRL.
     *
     * @throws IndexNotPublished
     */
    public function latest(Territory $territory = Territory::Mainland): IndexValue
    {
        $series = $this->insee->series($territory);

        return $series->latest() ?? throw IndexNotPublished::none($territory);
    }

    public function series(Territory $territory = Territory::Mainland): IndexSeries
    {
        return $this->insee->series($territory);
    }

    /**
     * Annual revision: the IRL of the lease's reference quarter against the
     * same quarter one year earlier.
     *
     * @param  string  $currentRent  Rent excluding charges.
     * @param  Quarter|string  $quarter  The quarter whose IRL is now applied (for example 2025-Q2).
     *
     * @throws IndexNotPublished
     */
    public function revise(string $currentRent, Quarter|string $quarter, Territory $territory = Territory::Mainland): RevisedRent
    {
        $quarter = $quarter instanceof Quarter ? $quarter : Quarter::parse($quarter);

        return RevisedRent::calculate(
            $currentRent,
            $this->value($quarter->oneYearBefore(), $territory),
            $this->value($quarter, $territory),
        );
    }

    /**
     * Revision between two explicit quarters, for example the base index
     * written in the lease and the latest one.
     *
     * @throws IndexNotPublished
     */
    public function reviseBetween(
        string $currentRent,
        Quarter|string $baseQuarter,
        Quarter|string $newQuarter,
        Territory $territory = Territory::Mainland,
    ): RevisedRent {
        return RevisedRent::calculate(
            $currentRent,
            $this->value($baseQuarter, $territory),
            $this->value($newQuarter, $territory),
        );
    }
}

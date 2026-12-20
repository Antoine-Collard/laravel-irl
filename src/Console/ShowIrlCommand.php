<?php

namespace AntoineCollard\LaravelIrl\Console;

use AntoineCollard\LaravelIrl\Exceptions\IndexNotPublished;
use AntoineCollard\LaravelIrl\Exceptions\InseeUnavailable;
use AntoineCollard\LaravelIrl\IndexValue;
use AntoineCollard\LaravelIrl\Insee\InseeClient;
use AntoineCollard\LaravelIrl\Irl;
use AntoineCollard\LaravelIrl\Territory;
use Illuminate\Console\Command;

final class ShowIrlCommand extends Command
{
    protected $signature = 'irl:show
        {territory=mainland : mainland, corsica or overseas}
        {--quarters=4 : Number of quarters to show}
        {--fresh : Ignore the cached series}';

    protected $description = 'Show the latest IRL published by INSEE';

    public function handle(Irl $irl, InseeClient $insee): int
    {
        $argument = $this->argument('territory');
        $territory = is_string($argument) ? Territory::tryFrom($argument) : null;

        if ($territory === null) {
            $this->error('Unknown territory. Use mainland, corsica or overseas.');

            return self::INVALID;
        }

        if ($this->option('fresh')) {
            $insee->forget($territory);
        }

        try {
            $values = $irl->series($territory)->last($this->quarters());
        } catch (InseeUnavailable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("IRL — {$territory->label()}");

        $this->table(
            ['Trimestre', 'IRL', 'Sur un an'],
            array_map(fn (IndexValue $value): array => [
                $value->quarter->toFrench(),
                $value->value,
                $this->yearOnYear($irl, $value),
            ], array_reverse($values)),
        );

        return self::SUCCESS;
    }

    private function quarters(): int
    {
        $option = $this->option('quarters');

        return is_numeric($option) ? max(1, (int) $option) : 4;
    }

    private function yearOnYear(Irl $irl, IndexValue $value): string
    {
        try {
            $base = $irl->value($value->quarter->oneYearBefore(), $value->territory);
        } catch (IndexNotPublished) {
            return '';
        }

        return $value->changeSince($base).' %';
    }
}

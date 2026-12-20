<?php

namespace AntoineCollard\LaravelIrl;

use Countable;

/**
 * The IRL values of one territory, oldest first.
 */
final readonly class IndexSeries implements Countable
{
    /**
     * @var list<IndexValue>
     */
    public array $values;

    /**
     * @param  iterable<IndexValue>  $values
     */
    public function __construct(
        public Territory $territory,
        iterable $values,
    ) {
        $byQuarter = [];

        foreach ($values as $value) {
            $byQuarter[(string) $value->quarter] = $value;
        }

        usort($byQuarter, static fn (IndexValue $a, IndexValue $b): int => $a->quarter->compareTo($b->quarter));

        $this->values = $byQuarter;
    }

    public function find(Quarter $quarter): ?IndexValue
    {
        foreach ($this->values as $value) {
            if ($value->quarter->equals($quarter)) {
                return $value;
            }
        }

        return null;
    }

    public function latest(): ?IndexValue
    {
        return $this->values === [] ? null : $this->values[array_key_last($this->values)];
    }

    /**
     * @return list<IndexValue>
     */
    public function last(int $count): array
    {
        return array_slice($this->values, -$count);
    }

    public function count(): int
    {
        return count($this->values);
    }
}

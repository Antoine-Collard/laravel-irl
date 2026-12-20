<?php

namespace AntoineCollard\LaravelIrl\Revision;

use AntoineCollard\LaravelIrl\Exceptions\InvalidAmount;
use AntoineCollard\LaravelIrl\Hundredths;
use AntoineCollard\LaravelIrl\IndexValue;

/**
 * Revised rent = current rent × new IRL ÷ base IRL (loi n° 89-462, art. 17-1).
 *
 * Every amount is a decimal string. The calculation runs in integer
 * hundredths, so the result is exact before it is rounded to the cent.
 */
final readonly class RevisedRent
{
    private function __construct(
        public string $currentRent,
        public string $revisedRent,
        public string $exactRevisedRent,
        public string $increase,
        public IndexValue $baseIndex,
        public IndexValue $newIndex,
    ) {}

    /**
     * @param  string  $currentRent  Rent excluding charges ("850", "850.00" or "850,00").
     */
    public static function calculate(string $currentRent, IndexValue $baseIndex, IndexValue $newIndex): self
    {
        $rent = Hundredths::parse($currentRent, 'current rent');

        if ($rent === 0) {
            throw InvalidAmount::zero('current rent');
        }

        $base = $baseIndex->hundredths();

        if ($base === 0) {
            throw InvalidAmount::zero('base IRL');
        }

        $numerator = $rent * $newIndex->hundredths();
        $revised = Hundredths::divideRoundingHalfUp($numerator, $base);

        return new self(
            currentRent: Hundredths::format($rent),
            revisedRent: Hundredths::format($revised),
            exactRevisedRent: Hundredths::divideToDecimals($numerator, $base * 100, 10),
            increase: Hundredths::format($revised - $rent),
            baseIndex: $baseIndex,
            newIndex: $newIndex,
        );
    }

    /**
     * Change of the index between the two quarters, in percent ("1.86").
     */
    public function indexChange(): string
    {
        return $this->newIndex->changeSince($this->baseIndex);
    }

    /**
     * @return array{current_rent:string, revised_rent:string, exact_revised_rent:string, increase:string, base_index:array{quarter:string, territory:string, value:string}, new_index:array{quarter:string, territory:string, value:string}, index_change:string}
     */
    public function toArray(): array
    {
        $index = static fn (IndexValue $value): array => [
            'quarter' => (string) $value->quarter,
            'territory' => $value->territory->value,
            'value' => $value->value,
        ];

        return [
            'current_rent' => $this->currentRent,
            'revised_rent' => $this->revisedRent,
            'exact_revised_rent' => $this->exactRevisedRent,
            'increase' => $this->increase,
            'base_index' => $index($this->baseIndex),
            'new_index' => $index($this->newIndex),
            'index_change' => $this->indexChange(),
        ];
    }
}

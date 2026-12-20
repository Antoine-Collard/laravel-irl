<?php

namespace AntoineCollard\LaravelIrl;

/**
 * One published IRL value.
 */
final readonly class IndexValue
{
    /**
     * @param  string  $value  The index exactly as INSEE publishes it, two decimals ("145.47").
     */
    public function __construct(
        public Quarter $quarter,
        public Territory $territory,
        public string $value,
    ) {}

    public static function of(Quarter $quarter, Territory $territory, string $value): self
    {
        return new self($quarter, $territory, Hundredths::format(Hundredths::parse($value, 'IRL value')));
    }

    /**
     * @internal
     */
    public function hundredths(): int
    {
        return Hundredths::parse($this->value, 'IRL value');
    }

    /**
     * Year-on-year change in percent, two decimals, rounded half up ("1.86").
     */
    public function changeSince(self $base): string
    {
        $difference = $this->hundredths() - $base->hundredths();
        $sign = $difference < 0 ? '-' : '';
        $basisPoints = Hundredths::divideRoundingHalfUp(abs($difference) * 10000, $base->hundredths());

        return $sign.Hundredths::format($basisPoints);
    }
}

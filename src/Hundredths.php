<?php

namespace AntoineCollard\LaravelIrl;

use AntoineCollard\LaravelIrl\Exceptions\InvalidAmount;

/**
 * Amounts and IRL values both have two decimals: working in hundredths keeps
 * every calculation in integers, so no float ever touches a rent.
 *
 * @internal
 */
final class Hundredths
{
    public static function parse(string|int $value, string $field): int
    {
        $normalized = str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], trim((string) $value));

        if (preg_match('/^(\d{1,9})(?:\.(\d{1,2}))?$/', $normalized, $matches) !== 1) {
            throw InvalidAmount::for($field, (string) $value);
        }

        return (int) $matches[1] * 100 + (int) str_pad($matches[2] ?? '0', 2, '0');
    }

    public static function format(int $hundredths): string
    {
        $sign = $hundredths < 0 ? '-' : '';
        $hundredths = abs($hundredths);

        return $sign.intdiv($hundredths, 100).'.'.str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * numerator / denominator rounded half up, for positive operands.
     */
    public static function divideRoundingHalfUp(int $numerator, int $denominator): int
    {
        return intdiv(2 * $numerator + $denominator, 2 * $denominator);
    }

    /**
     * numerator / denominator written out with a fixed number of decimals,
     * truncated, for positive operands.
     */
    public static function divideToDecimals(int $numerator, int $denominator, int $decimals): string
    {
        $integer = intdiv($numerator, $denominator);
        $remainder = $numerator % $denominator;
        $digits = '';

        for ($i = 0; $i < $decimals; $i++) {
            $remainder *= 10;
            $digits .= intdiv($remainder, $denominator);
            $remainder %= $denominator;
        }

        return $decimals === 0 ? (string) $integer : $integer.'.'.$digits;
    }
}

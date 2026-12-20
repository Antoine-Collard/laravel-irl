<?php

namespace AntoineCollard\LaravelIrl;

use InvalidArgumentException;
use Stringable;

/**
 * A calendar quarter, as INSEE names IRL periods (2025-Q2, "T2 2025").
 */
final readonly class Quarter implements Stringable
{
    public function __construct(
        public int $year,
        public int $number,
    ) {
        if ($number < 1 || $number > 4) {
            throw new InvalidArgumentException("A quarter is numbered from 1 to 4, {$number} given.");
        }

        if ($year < 1000 || $year > 9999) {
            throw new InvalidArgumentException("The year must have four digits, {$year} given.");
        }
    }

    public static function of(int $year, int $number): self
    {
        return new self($year, $number);
    }

    /**
     * Accepts "2025-Q2" (INSEE SDMX), "Q2 2025" and the French "T2 2025".
     */
    public static function parse(string $value): self
    {
        $value = strtoupper(trim($value));

        if (preg_match('/^(\d{4})-?[QT]([1-4])$/', $value, $matches) === 1) {
            return new self((int) $matches[1], (int) $matches[2]);
        }

        if (preg_match('/^[QT]([1-4])\s*-?\s*(\d{4})$/', $value, $matches) === 1) {
            return new self((int) $matches[2], (int) $matches[1]);
        }

        throw new InvalidArgumentException("\"{$value}\" is not a quarter. Expected 2025-Q2, Q2 2025 or T2 2025.");
    }

    public function previous(): self
    {
        return $this->number === 1
            ? new self($this->year - 1, 4)
            : new self($this->year, $this->number - 1);
    }

    public function next(): self
    {
        return $this->number === 4
            ? new self($this->year + 1, 1)
            : new self($this->year, $this->number + 1);
    }

    /**
     * The same quarter one year earlier: the base of an annual revision.
     */
    public function oneYearBefore(): self
    {
        return new self($this->year - 1, $this->number);
    }

    public function isBefore(self $other): bool
    {
        return $this->compareTo($other) < 0;
    }

    public function equals(self $other): bool
    {
        return $this->compareTo($other) === 0;
    }

    public function compareTo(self $other): int
    {
        return [$this->year, $this->number] <=> [$other->year, $other->number];
    }

    public function toFrench(): string
    {
        return "T{$this->number} {$this->year}";
    }

    public function __toString(): string
    {
        return "{$this->year}-Q{$this->number}";
    }
}

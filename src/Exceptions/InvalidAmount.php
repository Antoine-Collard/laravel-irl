<?php

namespace AntoineCollard\LaravelIrl\Exceptions;

use InvalidArgumentException;

final class InvalidAmount extends InvalidArgumentException
{
    public static function for(string $field, string $value): self
    {
        return new self("The {$field} must be a positive amount with at most two decimals, \"{$value}\" given.");
    }

    public static function zero(string $field): self
    {
        return new self("The {$field} must be greater than zero.");
    }
}

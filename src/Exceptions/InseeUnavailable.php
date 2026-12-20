<?php

namespace AntoineCollard\LaravelIrl\Exceptions;

use RuntimeException;
use Throwable;

final class InseeUnavailable extends RuntimeException
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self("The INSEE IRL series could not be read: {$reason}", previous: $previous);
    }
}

<?php

namespace AntoineCollard\LaravelIrl\Exceptions;

use AntoineCollard\LaravelIrl\Quarter;
use AntoineCollard\LaravelIrl\Territory;
use RuntimeException;

final class IndexNotPublished extends RuntimeException
{
    public static function for(Territory $territory, Quarter $quarter): self
    {
        return new self("INSEE has not published the IRL of {$quarter} for {$territory->label()}.");
    }

    public static function none(Territory $territory): self
    {
        return new self("INSEE has published no IRL for {$territory->label()}.");
    }
}

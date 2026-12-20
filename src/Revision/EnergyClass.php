<?php

namespace AntoineCollard\LaravelIrl\Revision;

/**
 * Energy class of the home on its DPE (diagnostic de performance énergétique).
 */
enum EnergyClass: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';
    case E = 'E';
    case F = 'F';
    case G = 'G';

    public function isFrozen(): bool
    {
        return $this === self::F || $this === self::G;
    }
}

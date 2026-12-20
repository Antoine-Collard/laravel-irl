<?php

namespace AntoineCollard\LaravelIrl\Revision;

enum LeaseType: string
{
    case Unfurnished = 'unfurnished';
    case Furnished = 'furnished';

    /**
     * Bail mobilité: the rent cannot be revised during the lease.
     */
    case Mobility = 'mobility';
}

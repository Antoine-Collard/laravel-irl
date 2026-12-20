<?php

use AntoineCollard\LaravelIrl\Tests\TestCase;

uses(TestCase::class)->in('Feature');

function inseeFixture(string $seriesId): string
{
    return (string) file_get_contents(__DIR__."/Fixtures/{$seriesId}.xml");
}

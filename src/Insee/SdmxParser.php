<?php

namespace AntoineCollard\LaravelIrl\Insee;

use AntoineCollard\LaravelIrl\Exceptions\InseeUnavailable;
use AntoineCollard\LaravelIrl\IndexSeries;
use AntoineCollard\LaravelIrl\IndexValue;
use AntoineCollard\LaravelIrl\Quarter;
use AntoineCollard\LaravelIrl\Territory;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Reads the SDMX 2.1 "StructureSpecificData" documents of the INSEE BDM API.
 */
final class SdmxParser
{
    public function parse(string $xml, Territory $territory): IndexSeries
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            throw InseeUnavailable::because('the response is not valid XML.');
        }

        $series = (new DOMXPath($document))->query('//*[local-name()="Series"]');
        $expectedId = $territory->seriesId();

        if ($series === false || $series->length === 0) {
            throw InseeUnavailable::because('the response holds no series.');
        }

        $values = [];

        foreach ($series as $node) {
            if (! $node instanceof DOMElement || $node->getAttribute('IDBANK') !== $expectedId) {
                continue;
            }

            foreach ($node->childNodes as $observation) {
                if (! $observation instanceof DOMElement || $observation->localName !== 'Obs') {
                    continue;
                }

                $period = $observation->getAttribute('TIME_PERIOD');
                $value = $observation->getAttribute('OBS_VALUE');

                if ($value === '' || $value === 'NaN') {
                    continue;
                }

                $values[] = IndexValue::of(Quarter::parse($period), $territory, $value);
            }
        }

        if ($values === []) {
            throw InseeUnavailable::because("series {$expectedId} has no observation.");
        }

        return new IndexSeries($territory, $values);
    }
}

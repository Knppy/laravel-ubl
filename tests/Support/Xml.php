<?php

declare(strict_types=1);

namespace Knppy\LaravelUbl\Tests\Support;

use DOMAttr;
use DOMDocument;
use DOMElement;
use RuntimeException;

/**
 * Reduces XML to what it says, so that layout, comments and prefixes do not matter.
 */
final class Xml
{
    /**
     * @return array<int, mixed>
     */
    public static function canonical(string $xml): array
    {
        $document = new DOMDocument;
        $document->loadXML($xml);

        return self::element($document->documentElement ?? throw new RuntimeException('The document is empty.'));
    }

    /**
     * @return array<int, mixed>
     */
    private static function element(DOMElement $element): array
    {
        $attributes = [];

        /** @var DOMAttr $attribute */
        foreach ($element->attributes as $attribute) {
            // Leaves out hints such as xsi:schemaLocation.
            if ($attribute->namespaceURI === null) {
                $attributes[$attribute->name] = $attribute->value;
            }
        }

        ksort($attributes);

        $children = [];

        foreach ($element->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $children[] = self::element($child);
            }
        }

        return [$element->namespaceURI, $element->localName, $attributes, $children === [] ? trim($element->textContent) : $children];
    }
}

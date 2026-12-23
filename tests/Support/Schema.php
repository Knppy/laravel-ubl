<?php

declare(strict_types=1);

namespace Knppy\LaravelUbl\Tests\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use LibXMLError;
use RuntimeException;

/**
 * The UBL 2.1 schemas downloaded by composer generate.
 */
final class Schema
{
    private const string XSD = __DIR__.'/../../build/ubl-2.1/xsd';

    /**
     * @return list<string> what the schema objects to, empty for a valid document
     */
    public static function errors(string $xml): array
    {
        $document = new DOMDocument;
        $document->loadXML($xml);
        $root = $document->documentElement->localName ?? throw new RuntimeException('The document is empty.');

        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $document->schemaValidate(self::XSD."/maindoc/UBL-{$root}-2.1.xsd");
        $errors = array_map(fn (LibXMLError $error): string => trim($error->message), libxml_get_errors());
        libxml_use_internal_errors($previous);

        return array_values($errors);
    }

    /**
     * The elements each complex type allows, in order.
     *
     * @return array<string, list<string>>
     */
    public static function sequences(): array
    {
        $sequences = [];

        foreach (self::definitions() as $xpath) {
            foreach ($xpath->query('/xsd:schema/xsd:complexType[@name]') ?: [] as $type) {
                /** @var DOMElement $type */
                foreach ($xpath->query('.//xsd:element[@ref]', $type) ?: [] as $element) {
                    /** @var DOMElement $element */
                    $sequences[$type->getAttribute('name')][] = $element->getAttribute('ref');
                }
            }
        }

        return $sequences;
    }

    /**
     * The complex type of each element.
     *
     * @return array<string, string>
     */
    public static function types(): array
    {
        $types = [];

        foreach (self::definitions() as $xpath) {
            foreach ($xpath->query('/xsd:schema/xsd:element[@name][@type]') ?: [] as $element) {
                /** @var DOMElement $element */
                $types[$element->getAttribute('name')] = $element->getAttribute('type');
            }
        }

        return $types;
    }

    /**
     * @return list<DOMXPath>
     */
    private static function definitions(): array
    {
        return array_map(function (string $file): DOMXPath {
            $document = new DOMDocument;
            $document->load(self::XSD.'/'.$file);

            $xpath = new DOMXPath($document);
            $xpath->registerNamespace('xsd', 'http://www.w3.org/2001/XMLSchema');

            return $xpath;
        }, [
            'maindoc/UBL-Invoice-2.1.xsd',
            'maindoc/UBL-CreditNote-2.1.xsd',
            'common/UBL-CommonAggregateComponents-2.1.xsd',
        ]);
    }
}

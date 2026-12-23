<?php

declare(strict_types=1);

namespace Knppy\LaravelUbl\Xml;

use BackedEnum;
use Brick\Math\BigDecimal;
use DateTimeImmutable;
use DOMDocument;
use DOMElement;
use Knppy\LaravelUbl\Exception\UnwritableDocumentException;
use Knppy\Ubl\Basic\Amount;
use Knppy\Ubl\Basic\BinaryObject;
use Knppy\Ubl\Basic\Identifier;
use Knppy\Ubl\Basic\ItemClassificationCode;
use Knppy\Ubl\Basic\PaymentMeansCode;
use Knppy\Ubl\Basic\Quantity;
use Knppy\Ubl\CreditNote;
use Knppy\Ubl\Invoice;

/**
 * Writes an invoice or credit note as UBL 2.1 XML.
 *
 * The data objects mirror UBL, so the writer walks the element order of the specification
 * and takes each element from the property with the same name. It does not check the
 * Peppol business rules.
 */
final class XmlWriter
{
    private const string CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';

    private const string CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    /**
     * @throws UnwritableDocumentException when the document holds something the XML cannot.
     */
    public function write(Invoice|CreditNote $document): string
    {
        $name = $document instanceof Invoice ? 'Invoice' : 'CreditNote';

        $xml = new DOMDocument('1.0', 'UTF-8');
        $xml->formatOutput = true;

        $root = $xml->createElementNS("urn:oasis:names:specification:ubl:schema:xsd:{$name}-2", $name);
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cac', self::CAC);
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cbc', self::CBC);
        $xml->appendChild($root);

        $this->aggregate($root, $document, Syntax::DOCUMENTS[$name], $name);

        return (string) $xml->saveXML();
    }

    /**
     * @param  array<string, array<string, mixed>>  $children  The elements the specification allows here, in order.
     */
    private function aggregate(DOMElement $parent, object $object, array $children, string $path): void
    {
        $unwritten = array_filter(get_object_vars($object), fn (mixed $value): bool => $value !== null && $value !== []);

        foreach ($children as $term => $grandchildren) {
            $property = $this->property($object, $term);

            if ($property === null || ! array_key_exists($property, $unwritten)) {
                continue;
            }

            foreach (is_array($unwritten[$property]) ? $unwritten[$property] : [$unwritten[$property]] as $value) {
                $this->element($parent, $term, $value, $grandchildren, "{$path}/{$term}");
            }

            unset($unwritten[$property]);
        }

        // Leaving a value out would change the meaning of the document without anyone noticing.
        if ($unwritten !== []) {
            throw new UnwritableDocumentException("{$path} has no element for: ".implode(', ', array_keys($unwritten)).'.');
        }
    }

    /**
     * The property holding an element: "cbc:EndpointID" is $endpointId, "cac:InvoiceLine" is $invoiceLines.
     */
    private function property(object $object, string $term): ?string
    {
        $name = lcfirst(str_replace(['URI', 'ID'], ['Uri', 'Id'], substr($term, 4)));

        foreach ([$name, $name.'s', (string) preg_replace('/y$/', 'ies', $name)] as $candidate) {
            if (property_exists($object, $candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  array<string, array<string, mixed>>  $children
     */
    private function element(DOMElement $parent, string $term, mixed $value, array $children, string $path): void
    {
        /** @var DOMDocument $xml */
        $xml = $parent->ownerDocument;
        $element = $xml->createElementNS(str_starts_with($term, 'cac:') ? self::CAC : self::CBC, $term);
        $parent->appendChild($element);

        [$text, $attributes] = match (true) {
            $value instanceof Amount => [(string) $value->value, ['currencyID' => $value->currency->value]],
            $value instanceof Quantity => [(string) $value->value, ['unitCode' => $value->unitCode]],
            $value instanceof Identifier => [$value->value, ['schemeID' => $value->schemeId]],
            $value instanceof BinaryObject => [$value->content, ['mimeCode' => $value->mimeCode->value, 'filename' => $value->filename]],
            $value instanceof PaymentMeansCode => [$value->value->value, ['name' => $value->name]],
            $value instanceof ItemClassificationCode => [$value->value, ['listID' => $value->listId->value, 'listVersionID' => $value->listVersionId]],
            $value instanceof DateTimeImmutable => [$value->format('Y-m-d'), []],
            $value instanceof BigDecimal => [(string) $value, []],
            $value instanceof BackedEnum => [(string) $value->value, []],
            is_bool($value) => [$value ? 'true' : 'false', []],
            is_string($value) => [$value, []],
            default => [null, []],
        };

        if ($text === null) {
            /** @var object $value */
            $this->aggregate($element, $value, $children, $path);

            // Peppol does not allow empty elements, such as a contact without any details.
            if (! $element->hasChildNodes()) {
                $parent->removeChild($element);
            }

            return;
        }

        $element->appendChild($xml->createTextNode($this->checked($text, $path)));

        foreach ($attributes as $name => $attribute) {
            if ($attribute !== null) {
                $element->setAttribute($name, $this->checked($attribute, "{$path}/@{$name}"));
            }
        }
    }

    /**
     * Makes sure a text only has characters XML 1.0 can hold, so the result is always well formed.
     */
    private function checked(string $text, string $path): string
    {
        if (preg_match('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', $text) !== 0) {
            throw new UnwritableDocumentException("{$path} is not valid UTF-8 or contains a control character.");
        }

        return $text;
    }
}

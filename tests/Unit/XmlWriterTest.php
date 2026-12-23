<?php

declare(strict_types=1);

use Knppy\LaravelUbl\Exception\UnwritableDocumentException;
use Knppy\LaravelUbl\Tests\Support\ExampleLoader;
use Knppy\LaravelUbl\Tests\Support\Schema;
use Knppy\LaravelUbl\Tests\Support\Specification;
use Knppy\LaravelUbl\Tests\Support\Xml;
use Knppy\LaravelUbl\Xml\Syntax;
use Knppy\LaravelUbl\Xml\XmlWriter;
use Knppy\Ubl\Aggregate\Address;
use Knppy\Ubl\Aggregate\ClassifiedTaxCategory;
use Knppy\Ubl\Aggregate\Contact;
use Knppy\Ubl\Aggregate\Country;
use Knppy\Ubl\Aggregate\CustomerParty;
use Knppy\Ubl\Aggregate\InvoiceLine;
use Knppy\Ubl\Aggregate\Item;
use Knppy\Ubl\Aggregate\LegalMonetaryTotal;
use Knppy\Ubl\Aggregate\Party;
use Knppy\Ubl\Aggregate\PartyLegalEntity;
use Knppy\Ubl\Aggregate\Price;
use Knppy\Ubl\Aggregate\SupplierParty;
use Knppy\Ubl\Basic\Amount;
use Knppy\Ubl\Basic\Identifier;
use Knppy\Ubl\Basic\Quantity;
use Knppy\Ubl\Code\CountryCode;
use Knppy\Ubl\Code\CurrencyCode;
use Knppy\Ubl\Code\ElectronicAddressScheme;
use Knppy\Ubl\Code\UnitCode;
use Knppy\Ubl\Code\VatCategoryCode;
use Knppy\Ubl\CreditNote;
use Knppy\Ubl\Invoice;

/**
 * The least an invoice can hold, with room to make it unusual.
 */
function smallInvoice(mixed ...$arguments): Invoice
{
    $party = new Party(
        endpointId: new Identifier('12345678', ElectronicAddressScheme::Eas0106),
        postalAddress: new Address(new Country(CountryCode::NL)),
        partyLegalEntity: new PartyLegalEntity('Acme B.V.'),
        contact: new Contact,
    );
    $amount = new Amount('10.00', CurrencyCode::EUR);

    return new Invoice(...$arguments + [
        'id' => '1',
        'issueDate' => new DateTimeImmutable('2026-12-23'),
        'documentCurrencyCode' => CurrencyCode::EUR,
        'accountingSupplierParty' => new SupplierParty($party),
        'accountingCustomerParty' => new CustomerParty($party),
        'taxTotals' => [],
        'legalMonetaryTotal' => new LegalMonetaryTotal($amount, $amount, $amount, $amount),
        'invoiceLines' => [new InvoiceLine(
            id: '1',
            invoicedQuantity: new Quantity(1, UnitCode::Hour),
            lineExtensionAmount: $amount,
            item: new Item('Work', new ClassifiedTaxCategory(VatCategoryCode::StandardRate, 21)),
            price: new Price($amount),
        )],
    ]);
}

dataset('examples', function (): array {
    $examples = [];

    foreach (glob(Specification::EXAMPLES.'/*.xml') ?: [] as $file) {
        $examples[basename($file)] = [$file];
    }

    return $examples;
});

it('writes an official example as it was published', function (string $file) {
    $xml = new XmlWriter()->write(ExampleLoader::load($file));

    expect(Xml::canonical($xml))->toBe(Xml::canonical((string) file_get_contents($file)))
        ->and(Schema::errors($xml))->toBe([]);
})->with('examples');

it('escapes text', function () {
    $xml = new XmlWriter()->write(smallInvoice(note: 'Fish & <chips> "today"'));

    expect($xml)->toContain('<cbc:Note>Fish &amp; &lt;chips&gt; "today"</cbc:Note>')
        ->and(Schema::errors($xml))->toBe([]);
});

it('leaves out an element that would be empty', function () {
    expect(new XmlWriter()->write(smallInvoice()))->not->toContain('Contact');
});

it('refuses a text that XML cannot hold', function (string $note) {
    new XmlWriter()->write(smallInvoice(note: $note));
})->with([
    'a control character' => "page\x0Cbreak",
    'invalid UTF-8' => "caf\xE9",
])->throws(UnwritableDocumentException::class, 'Invoice/cbc:Note');

it('refuses a value the document has no element for', function () {
    $contact = new Party(
        endpointId: new Identifier('1', ElectronicAddressScheme::Eas0106),
        postalAddress: new Address(new Country(CountryCode::NL)),
        partyLegalEntity: new PartyLegalEntity('Klant B.V.', companyLegalForm: 'Only for sellers'),
    );

    new XmlWriter()->write(smallInvoice(accountingCustomerParty: new CustomerParty($contact)));
})->throws(UnwritableDocumentException::class, 'companyLegalForm');

it('has an element for every property of the data objects', function () {
    $matched = [];

    $walk = function (string $class, array $children) use (&$walk, &$matched): void {
        $matched[$class] ??= [];

        foreach ($children as $term => $grandchildren) {
            $property = Specification::property($class, $term);

            if ($property === null) {
                continue;
            }

            $matched[$class][] = $property->getName();
            $type = ltrim((string) $property->getType(), '?');
            $type = $type === 'array' ? Specification::itemClass($class, $property->getName()) : $type;

            if (str_starts_with($type, 'Knppy\\Ubl\\Aggregate\\')) {
                $walk($type, $grandchildren);
            }
        }
    };

    $walk(Invoice::class, Syntax::DOCUMENTS['Invoice']);
    $walk(CreditNote::class, Syntax::DOCUMENTS['CreditNote']);

    $missing = [];

    foreach ($matched as $class => $properties) {
        foreach (new ReflectionClass($class)->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if (! in_array($property->getName(), $properties, true)) {
                $missing[] = $class.'::$'.$property->getName();
            }
        }
    }

    $aggregates = glob(dirname((string) new ReflectionClass(Party::class)->getFileName()).'/*.php') ?: [];

    expect($missing)->toBe([])
        ->and(count($matched))->toBe(count($aggregates) + 2);
});

it('orders the elements as the schema does', function (string $document) {
    $sequences = Schema::sequences();
    $types = Schema::types();
    $wrong = [];

    $walk = function (string $type, array $children, string $path) use (&$walk, &$wrong, $sequences, $types): void {
        $last = -1;

        foreach ($children as $term => $grandchildren) {
            $position = array_search($term, $sequences[$type] ?? [], true);

            if ($position === false || $position <= $last) {
                $wrong[] = "{$path}/{$term}";

                continue;
            }

            $last = $position;

            if ($grandchildren !== []) {
                $walk($types[substr($term, 4)], $grandchildren, "{$path}/{$term}");
            }
        }
    };

    $walk("{$document}Type", Syntax::DOCUMENTS[$document], $document);

    expect($wrong)->toBe([]);
})->with(['Invoice', 'CreditNote']);

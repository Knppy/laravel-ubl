<div align="center">
    <h1>Laravel UBL</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/knppy/laravel-ubl"><img src="https://img.shields.io/packagist/v/knppy/laravel-ubl.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/knppy/laravel-ubl"><img src="https://img.shields.io/packagist/php-v/knppy/laravel-ubl.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/knppy/laravel-ubl"><img src="https://badge.laravel.cloud/badge/knppy/laravel-ubl?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/knppy/laravel-ubl/actions"><img alt="GitHub Workflow Status (master)" src="https://img.shields.io/github/actions/workflow/status/knppy/laravel-ubl/tests.yml?branch=master&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/knppy/laravel-ubl"><img src="https://img.shields.io/packagist/dt/knppy/laravel-ubl.svg?style=flat-square" alt="Total Downloads"></a>
</p>

Write [Peppol BIS Billing 3.0](https://docs.peppol.eu/poacc/billing/3.0/) (UBL) e-invoices from Laravel. The data objects, code lists and totals calculation come from [`knppy/ubl`](https://github.com/knppy/ubl); this package turns them into XML.

It does **not** validate documents against the Peppol business rules, read incoming XML, or send documents over the Peppol network.

## Installation

Requires PHP 8.4 and Laravel 12 or 13. On Laravel 12 you need 12.27.1 or later, the first release that allows a `brick/math` version `knppy/ubl` works with.

```bash
composer require knppy/laravel-ubl
```

## Your company

Describe your own company and bank account in your `.env` file:

```dotenv
UBL_SUPPLIER_NAME="Acme B.V."
UBL_SUPPLIER_COMPANY_ID=12345678
UBL_SUPPLIER_COMPANY_ID_SCHEME=0106
UBL_SUPPLIER_VAT_NUMBER=NL123456789B01
UBL_SUPPLIER_ENDPOINT_ID=12345678
UBL_SUPPLIER_ENDPOINT_SCHEME=0106
UBL_SUPPLIER_STREET="Dorpsstraat 1"
UBL_SUPPLIER_CITY=Utrecht
UBL_SUPPLIER_POSTAL_ZONE="3511 AA"
UBL_SUPPLIER_COUNTRY=NL

UBL_PAYMENT_IBAN=NL91ABNA0417164300
```

The registration name, endpoint ID, endpoint scheme and country are required, as is the IBAN when you use `paymentMeans()`. A missing or unknown value throws an `InvalidConfigurationException` that names the config key.

The other variables are `UBL_SUPPLIER_TRADING_NAME`, `UBL_SUPPLIER_ADDITIONAL_STREET`, `UBL_SUPPLIER_CONTACT_NAME`, `UBL_SUPPLIER_CONTACT_TELEPHONE`, `UBL_SUPPLIER_CONTACT_EMAIL`, `UBL_PAYMENT_BIC`, `UBL_PAYMENT_ACCOUNT_NAME` and `UBL_PAYMENT_MEANS` (`58`, a SEPA credit transfer, by default).

To change where the values come from, publish the config file:

```bash
php artisan vendor:publish --tag="laravel-ubl-config"
```

## Usage

```php
use Knppy\LaravelUbl\Facades\LaravelUbl;
use Knppy\Ubl\Aggregate\Address;
use Knppy\Ubl\Aggregate\ClassifiedTaxCategory;
use Knppy\Ubl\Aggregate\Country;
use Knppy\Ubl\Aggregate\CustomerParty;
use Knppy\Ubl\Aggregate\InvoiceLine;
use Knppy\Ubl\Aggregate\Item;
use Knppy\Ubl\Aggregate\Party;
use Knppy\Ubl\Aggregate\PartyLegalEntity;
use Knppy\Ubl\Aggregate\Price;
use Knppy\Ubl\Basic\Amount;
use Knppy\Ubl\Basic\Identifier;
use Knppy\Ubl\Basic\Quantity;
use Knppy\Ubl\Calculation\LineCalculator;
use Knppy\Ubl\Calculation\TotalsCalculator;
use Knppy\Ubl\Code\CountryCode;
use Knppy\Ubl\Code\CurrencyCode;
use Knppy\Ubl\Code\ElectronicAddressScheme;
use Knppy\Ubl\Code\IdentifierScheme;
use Knppy\Ubl\Code\UnitCode;
use Knppy\Ubl\Code\VatCategoryCode;
use Knppy\Ubl\Invoice;

$customer = new CustomerParty(new Party(
    endpointId: new Identifier('87654321', ElectronicAddressScheme::Eas0106),
    postalAddress: new Address(new Country(CountryCode::NL), streetName: 'Markt 2', cityName: 'Delft', postalZone: '2611 GP'),
    partyLegalEntity: new PartyLegalEntity('Klant B.V.', new Identifier('87654321', IdentifierScheme::Icd0106)),
));

$quantity = new Quantity('7.5', UnitCode::Hour);
$price = new Price(new Amount('95.00', CurrencyCode::EUR));

$line = new InvoiceLine(
    id: '1',
    invoicedQuantity: $quantity,
    lineExtensionAmount: LineCalculator::lineExtensionAmount($quantity, $price),
    item: new Item('Consultancy', new ClassifiedTaxCategory(VatCategoryCode::StandardRate, 21)),
    price: $price,
);

$totals = TotalsCalculator::calculate(CurrencyCode::EUR, [$line]);

$xml = LaravelUbl::toXml(new Invoice(
    id: '2026-0001',
    issueDate: new DateTimeImmutable('2026-12-23'),
    dueDate: new DateTimeImmutable('2027-01-22'),
    documentCurrencyCode: CurrencyCode::EUR,
    buyerReference: 'PO-4711',
    accountingSupplierParty: LaravelUbl::supplier(),
    accountingCustomerParty: $customer,
    paymentMeans: [LaravelUbl::paymentMeans('2026-0001')],
    taxTotals: $totals->taxTotals,
    legalMonetaryTotal: $totals->legalMonetaryTotal,
    invoiceLines: [$line],
));
```

`toXml()` takes an `Invoice` or a `CreditNote` and returns the document as a string. Store or send it as you like:

```php
Storage::put('invoices/2026-0001.xml', $xml);
```

See the [`knppy/ubl` documentation](https://github.com/knppy/ubl#readme) for the data objects and the calculator.

### What the writer checks

The elements are written in the order UBL requires. The writer throws an `UnwritableDocumentException` when it would otherwise produce broken or incomplete XML:

- a value that has no element at that place, such as a legal form on the buyer;
- a text that is not valid UTF-8, or contains a control character.

Everything else is up to the document you pass in. Validate it with the official Schematron, or through your Peppol access point, before relying on it.

## Development

```bash
composer generate
composer test
composer test:schematron
```

`composer generate` downloads the Peppol specification and the UBL schemas into `build/`, and writes `src/Xml/Syntax.php`. Run it once before the tests.

`composer test:schematron` validates the written XML with the official Peppol rules. It needs Java or Docker.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Laravel UBL! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Michael Beers](https://github.com/knppy)
- [All Contributors](../../contributors)

## License

Laravel UBL is open-sourced software licensed under the [MIT license](LICENSE.md).

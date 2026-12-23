<?php

declare(strict_types=1);

namespace Knppy\LaravelUbl\Tests\Support;

use DateTimeImmutable;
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

/**
 * A configured company and the invoice from the README.
 */
final class Company
{
    public static function configure(): void
    {
        config()->set('ubl.supplier', [
            'registration_name' => 'Acme B.V.',
            'trading_name' => 'Acme',
            'company_id' => '12345678',
            'company_id_scheme' => '0106',
            'vat_number' => 'NL123456789B01',
            'endpoint_id' => '12345678',
            'endpoint_scheme' => '0106',
            'address' => [
                'street' => 'Dorpsstraat 1',
                'additional_street' => null,
                'city' => 'Utrecht',
                'postal_zone' => '3511 AA',
                'country' => 'NL',
            ],
            'contact' => ['name' => 'Sam', 'telephone' => '', 'email' => 'invoices@example.com'],
        ]);

        config()->set('ubl.payment', [
            'means' => '58',
            'iban' => 'NL91ABNA0417164300',
            'bic' => 'ABNANL2A',
            'account_name' => 'Acme B.V.',
        ]);
    }

    public static function invoice(?string $buyerReference = 'PO-4711'): Invoice
    {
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

        return new Invoice(
            id: '2026-0001',
            issueDate: new DateTimeImmutable('2026-12-23'),
            dueDate: new DateTimeImmutable('2027-01-22'),
            documentCurrencyCode: CurrencyCode::EUR,
            buyerReference: $buyerReference,
            accountingSupplierParty: LaravelUbl::supplier(),
            accountingCustomerParty: $customer,
            paymentMeans: [LaravelUbl::paymentMeans('2026-0001')],
            taxTotals: $totals->taxTotals,
            legalMonetaryTotal: $totals->legalMonetaryTotal,
            invoiceLines: [$line],
        );
    }
}

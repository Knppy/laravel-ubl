<?php

declare(strict_types=1);

namespace Knppy\LaravelUbl;

use BackedEnum;
use Illuminate\Contracts\Config\Repository;
use Knppy\LaravelUbl\Exception\InvalidConfigurationException;
use Knppy\LaravelUbl\Exception\UnwritableDocumentException;
use Knppy\LaravelUbl\Xml\XmlWriter;
use Knppy\Ubl\Aggregate\Address;
use Knppy\Ubl\Aggregate\Contact;
use Knppy\Ubl\Aggregate\Country;
use Knppy\Ubl\Aggregate\FinancialInstitutionBranch;
use Knppy\Ubl\Aggregate\Party;
use Knppy\Ubl\Aggregate\PartyLegalEntity;
use Knppy\Ubl\Aggregate\PartyName;
use Knppy\Ubl\Aggregate\PartyTaxScheme;
use Knppy\Ubl\Aggregate\PayeeFinancialAccount;
use Knppy\Ubl\Aggregate\PaymentMeans;
use Knppy\Ubl\Aggregate\SupplierParty;
use Knppy\Ubl\Basic\Identifier;
use Knppy\Ubl\Basic\PaymentMeansCode;
use Knppy\Ubl\Code\CountryCode;
use Knppy\Ubl\Code\ElectronicAddressScheme;
use Knppy\Ubl\Code\IdentifierScheme;
use Knppy\Ubl\Code\PaymentMeansType;
use Knppy\Ubl\CreditNote;
use Knppy\Ubl\Invoice;

class LaravelUbl
{
    public function __construct(
        private readonly Repository $config,
        private readonly XmlWriter $writer,
    ) {}

    /**
     * @throws UnwritableDocumentException when the document holds something the XML cannot.
     */
    public function toXml(Invoice|CreditNote $document): string
    {
        return $this->writer->write($document);
    }

    /**
     * Your own company, as configured in ubl.supplier.
     *
     * @throws InvalidConfigurationException
     */
    public function supplier(): SupplierParty
    {
        $companyId = $this->value('supplier.company_id');
        $vatNumber = $this->value('supplier.vat_number');
        $tradingName = $this->value('supplier.trading_name');
        $contact = new Contact(
            $this->value('supplier.contact.name'),
            $this->value('supplier.contact.telephone'),
            $this->value('supplier.contact.email'),
        );

        return new SupplierParty(new Party(
            endpointId: new Identifier(
                $this->required('supplier.endpoint_id'),
                $this->code('supplier.endpoint_scheme', ElectronicAddressScheme::class) ?? $this->missing('supplier.endpoint_scheme'),
            ),
            postalAddress: new Address(
                new Country($this->code('supplier.address.country', CountryCode::class) ?? $this->missing('supplier.address.country')),
                streetName: $this->value('supplier.address.street'),
                additionalStreetName: $this->value('supplier.address.additional_street'),
                cityName: $this->value('supplier.address.city'),
                postalZone: $this->value('supplier.address.postal_zone'),
            ),
            partyLegalEntity: new PartyLegalEntity(
                $this->required('supplier.registration_name'),
                $companyId === null ? null : new Identifier($companyId, $this->code('supplier.company_id_scheme', IdentifierScheme::class)),
            ),
            partyName: $tradingName === null ? null : new PartyName($tradingName),
            partyTaxSchemes: $vatNumber === null ? [] : [new PartyTaxScheme($vatNumber)],
            contact: $contact == new Contact ? null : $contact,
        ));
    }

    /**
     * Payment into your own bank account, as configured in ubl.payment.
     *
     * @param  string|null  $paymentId  The reference the buyer has to mention with the payment.
     *
     * @throws InvalidConfigurationException
     */
    public function paymentMeans(?string $paymentId = null): PaymentMeans
    {
        $bic = $this->value('payment.bic');

        return new PaymentMeans(
            new PaymentMeansCode($this->code('payment.means', PaymentMeansType::class) ?? $this->missing('payment.means')),
            paymentId: $paymentId,
            payeeFinancialAccount: new PayeeFinancialAccount(
                $this->required('payment.iban'),
                $this->value('payment.account_name'),
                $bic === null ? null : new FinancialInstitutionBranch($bic),
            ),
        );
    }

    /**
     * A configured value, where an empty one counts as absent.
     */
    private function value(string $key): ?string
    {
        $value = $this->config->get("ubl.{$key}");

        if ($value === null || $value === '') {
            return null;
        }

        if (! is_string($value) && ! is_int($value)) {
            throw InvalidConfigurationException::invalid("ubl.{$key}", get_debug_type($value));
        }

        return (string) $value;
    }

    private function required(string $key): string
    {
        return $this->value($key) ?? $this->missing($key);
    }

    private function missing(string $key): never
    {
        throw InvalidConfigurationException::missing("ubl.{$key}");
    }

    /**
     * @template T of BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return T|null
     */
    private function code(string $key, string $enum): ?BackedEnum
    {
        $value = $this->value($key);

        if ($value === null) {
            return null;
        }

        return $enum::tryFrom($value) ?? throw InvalidConfigurationException::invalid("ubl.{$key}", $value);
    }
}

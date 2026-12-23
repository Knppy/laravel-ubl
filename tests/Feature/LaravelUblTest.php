<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;
use Knppy\LaravelUbl\Exception\InvalidConfigurationException;
use Knppy\LaravelUbl\Facades\LaravelUbl;
use Knppy\LaravelUbl\LaravelUblServiceProvider;
use Knppy\LaravelUbl\Tests\Support\Company;
use Knppy\LaravelUbl\Tests\Support\Schema;

beforeEach(fn () => Company::configure());

it('writes an invoice from the configured company', function () {
    $xml = LaravelUbl::toXml(Company::invoice());

    expect($xml)
        ->toContain('<cbc:RegistrationName>Acme B.V.</cbc:RegistrationName>')
        ->toContain('<cbc:EndpointID schemeID="0106">12345678</cbc:EndpointID>')
        ->toContain('<cbc:PayableAmount currencyID="EUR">862.13</cbc:PayableAmount>')
        ->and(Schema::errors($xml))->toBe([]);
});

it('builds the supplier', function () {
    $party = LaravelUbl::supplier()->party;

    expect($party->partyName?->name)->toBe('Acme')
        ->and($party->partyLegalEntity->companyId?->schemeId)->toBe('0106')
        ->and($party->partyTaxSchemes[0]->companyId)->toBe('NL123456789B01')
        ->and($party->contact?->electronicMail)->toBe('invoices@example.com')
        ->and($party->contact?->telephone)->toBeNull();
});

it('leaves out what is not configured', function () {
    config()->set('ubl.supplier', [
        'registration_name' => 'Acme B.V.',
        'endpoint_id' => 12345678,
        'endpoint_scheme' => '0106',
        'address' => ['country' => 'NL'],
    ]);

    $party = LaravelUbl::supplier()->party;

    expect($party->endpointId->value)->toBe('12345678')
        ->and($party->partyName)->toBeNull()
        ->and($party->partyTaxSchemes)->toBe([])
        ->and($party->partyLegalEntity->companyId)->toBeNull()
        ->and($party->contact)->toBeNull();
});

it('builds the payment means', function () {
    $means = LaravelUbl::paymentMeans('2026-0001');

    expect($means->paymentMeansCode->value->value)->toBe('58')
        ->and($means->paymentId)->toBe('2026-0001')
        ->and($means->payeeFinancialAccount?->id)->toBe('NL91ABNA0417164300')
        ->and($means->payeeFinancialAccount?->financialInstitutionBranch?->id)->toBe('ABNANL2A');
});

it('names the config key that is missing', function (string $key, string $method) {
    config()->set($key, '');

    expect(fn () => LaravelUbl::{$method}())->toThrow(InvalidConfigurationException::class, $key);
})->with([
    ['ubl.supplier.registration_name', 'supplier'],
    ['ubl.supplier.endpoint_id', 'supplier'],
    ['ubl.supplier.endpoint_scheme', 'supplier'],
    ['ubl.supplier.address.country', 'supplier'],
    ['ubl.payment.means', 'paymentMeans'],
    ['ubl.payment.iban', 'paymentMeans'],
]);

it('names the config key with an unknown code', function (string $key, string $method) {
    config()->set($key, 'XXXX');

    expect(fn () => LaravelUbl::{$method}())->toThrow(InvalidConfigurationException::class, "[{$key}] does not accept [XXXX]");
})->with([
    ['ubl.supplier.endpoint_scheme', 'supplier'],
    ['ubl.supplier.company_id_scheme', 'supplier'],
    ['ubl.supplier.address.country', 'supplier'],
    ['ubl.payment.means', 'paymentMeans'],
]);

it('refuses a config value that is not text', function () {
    config()->set('ubl.supplier.endpoint_id', ['12345678']);

    LaravelUbl::supplier();
})->throws(InvalidConfigurationException::class, 'array');

it('publishes the config file', function () {
    $paths = ServiceProvider::pathsToPublish(LaravelUblServiceProvider::class, 'laravel-ubl-config');

    expect(array_values($paths))->toBe([config_path('ubl.php')]);
});

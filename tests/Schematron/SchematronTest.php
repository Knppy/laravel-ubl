<?php

declare(strict_types=1);

use Knppy\LaravelUbl\Facades\LaravelUbl;
use Knppy\LaravelUbl\Tests\Support\Company;
use Knppy\LaravelUbl\Tests\Support\ExampleLoader;
use Knppy\LaravelUbl\Tests\Support\Schematron;
use Knppy\LaravelUbl\Tests\Support\Specification;

/*
 * Not part of composer test, as it needs Java or Docker. Run composer test:schematron.
 */
it('passes the official rules', function () {
    Company::configure();

    $directory = 'build/schematron/documents';
    $path = dirname(__DIR__, 2).'/'.$directory;

    if (! is_dir($path)) {
        mkdir($path, recursive: true);
    }

    array_map(unlink(...), glob($path.'/*.xml') ?: []);

    foreach (glob(Specification::EXAMPLES.'/*.xml') ?: [] as $file) {
        file_put_contents($path.'/'.basename($file), LaravelUbl::toXml(ExampleLoader::load($file)));
    }

    file_put_contents($path.'/configured-invoice.xml', LaravelUbl::toXml(Company::invoice()));

    // Proves the rules run at all: an invoice needs a buyer reference or an order reference.
    file_put_contents($path.'/without-buyer-reference.xml', LaravelUbl::toXml(Company::invoice(buyerReference: null)));

    $failures = Schematron::validate($directory);
    $expected = $failures['without-buyer-reference.xml'] ?? [];
    unset($failures['without-buyer-reference.xml']);

    expect($failures)->toHaveCount(11)
        ->and(array_filter($failures))->toBe([])
        ->and(implode("\n", $expected))->toContain('PEPPOL-EN16931-R003');
});

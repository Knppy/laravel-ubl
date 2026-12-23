<?php

declare(strict_types=1);

namespace Knppy\LaravelUbl\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string toXml(\Knppy\Ubl\Invoice|\Knppy\Ubl\CreditNote $document)
 * @method static \Knppy\Ubl\Aggregate\SupplierParty supplier()
 * @method static \Knppy\Ubl\Aggregate\PaymentMeans paymentMeans(?string $paymentId = null)
 *
 * @see \Knppy\LaravelUbl\LaravelUbl
 */
class LaravelUbl extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Knppy\LaravelUbl\LaravelUbl::class;
    }
}

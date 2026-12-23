<?php

declare(strict_types=1);

namespace Knppy\LaravelUbl\Tests;

use Knppy\LaravelUbl\LaravelUblServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            LaravelUblServiceProvider::class,
        ];
    }
}

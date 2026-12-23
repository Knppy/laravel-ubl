<?php

declare(strict_types=1);

namespace Knppy\LaravelUbl\Exception;

use InvalidArgumentException;
use Knppy\LaravelUbl\Contract\Exception;

final class InvalidConfigurationException extends InvalidArgumentException implements Exception
{
    public static function missing(string $key): self
    {
        return new self("The config value [{$key}] is required.");
    }

    public static function invalid(string $key, string $value): self
    {
        return new self("The config value [{$key}] does not accept [{$value}].");
    }
}

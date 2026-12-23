<?php

declare(strict_types=1);

namespace Knppy\LaravelUbl\Exception;

use InvalidArgumentException;
use Knppy\LaravelUbl\Contract\Exception;

final class UnwritableDocumentException extends InvalidArgumentException implements Exception {}

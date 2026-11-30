<?php

declare(strict_types=1);

namespace App\Infrastructure\Routing;

use Symfony\Component\Routing\Exception\InvalidParameterException;

final class UnrepresentablePathException extends InvalidParameterException
{
}

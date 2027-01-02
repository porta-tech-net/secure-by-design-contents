<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\PersistenceIntegrity\Conditional;

use RuntimeException;

final class ConcurrentUpdateException extends RuntimeException
{
}
<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\ReadOnce\Restricted;

use InvalidArgumentException;
use LogicException;

final class PlainPassword
{
    private ?string $value;

    public function __construct(
        #[\SensitiveParameter]
        string $value
    ) {
        if (isset($this->value) || $this->isConsumed()) {
            throw new LogicException(
                'Password is already initialized'
            );
        }

        if ($value === '') {
            throw new InvalidArgumentException(
                'Password must not be empty'
            );
        }

        $this->value = $value;
    }

    public function consume(): string
    {
        if ($this->value === null) {
            throw new LogicException(
                'Password has already been consumed'
            );
        }

        $value = $this->value;

        $this->value = null;

        return $value;
    }

    private function isConsumed(): bool
    {
        return array_key_exists(
            'value',
            get_object_vars($this)
        ) && $this->value === null;
    }

    private function __clone(): void
    {
    }

    public function __serialize(): array
    {
        throw new LogicException(
            'Password serialization is prohibited'
        );
    }

    public function __unserialize(array $data): void
    {
        throw new LogicException(
            'Password unserialization is prohibited'
        );
    }

    public function __debugInfo(): array
    {
        return [
            'value' => '[REDACTED]',
        ];
    }
}
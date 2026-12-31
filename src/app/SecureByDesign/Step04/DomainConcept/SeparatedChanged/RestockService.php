<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\DomainConcept\SeparatedChanged;

final class RestockService
{
    private int $availableStock = 20;

    public function restock(RestockQuantity $quantity): array
    {
        $this->availableStock += $quantity->value();

        return [
            'restocked_quantity' => $quantity->value(),
            'available_stock' => $this->availableStock,
        ];
    }

    public function getAvailableStock(): int
    {
        return $this->availableStock;
    }
}
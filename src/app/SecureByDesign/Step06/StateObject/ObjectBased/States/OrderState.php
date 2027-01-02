<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\StateObject\ObjectBased\States;

use App\SecureByDesign\Step06\StateObject\Shared\OrderStatus;

interface OrderState
{
    public function status(): OrderStatus;

    public function toArray(): array;
}
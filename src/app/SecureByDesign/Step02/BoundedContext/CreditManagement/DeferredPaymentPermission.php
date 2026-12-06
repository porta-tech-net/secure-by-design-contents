<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step02\BoundedContext\CreditManagement;

interface DeferredPaymentPermission
{
    public function allowsDeferredPayment(
        int $customerId
    ): bool;
}
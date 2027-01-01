<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use InvalidArgumentException;
use DomainException;

use App\SecureByDesign\Step05\FailureIntegrity\PartialUpdate\Purchase as PartialPurchase;
use App\SecureByDesign\Step05\FailureIntegrity\ValidatedUpdate\Purchase as ValidatedPurchase;

final class Step05FailureIntegrityTest extends TestCase
{
    public function test_normal_purchase_has_same_result(): void
    {
        $partial = new PartialPurchase(1001);
        $validated = new ValidatedPurchase(1001);

        $partial->purchase(5);
        $validated->purchase(5);

        $this->assertSame(
            $partial->details(),
            $validated->details()
        );
    }

    public function test_partial_update_changes_state_on_failure(): void
    {
        $purchase = new PartialPurchase(1001);

        $purchase->purchase(5);

        $before = $purchase->details();

        try {
            $purchase->purchase(6);

            $this->fail('Exception was not thrown');
        } catch (DomainException $e) {
            $this->assertNotSame(
                $before,
                $purchase->details()
            );

            $this->assertSame(
                11000,
                $purchase->details()['total_amount']
            );
        }
    }

    public function test_validated_update_preserves_state_on_failure(): void
    {
        $purchase = new ValidatedPurchase(1001);

        $purchase->purchase(5);

        $before = $purchase->details();

        try {
            $purchase->purchase(6);

            $this->fail('Exception was not thrown');
        } catch (DomainException $e) {
            $this->assertSame(
                $before,
                $purchase->details()
            );
        }
    }

    public function test_valid_purchase_can_follow_failed_purchase(): void
    {
        $purchase = new ValidatedPurchase(1001);

        $purchase->purchase(5);

        try {
            $purchase->purchase(6);

            $this->fail('Exception was not thrown');
        } catch (DomainException $e) {
            $this->assertSame(
                5000,
                $purchase->details()['total_amount']
            );
        }

        $purchase->purchase(3);

        $this->assertSame(
            8000,
            $purchase->details()['total_amount']
        );
    }

    public function test_purchase_amount_boundary(): void
    {
        $purchase = new ValidatedPurchase(1001);

        $purchase->purchase(10);

        $this->assertSame(
            10000,
            $purchase->details()['total_amount']
        );

        $before = $purchase->details();

        try {
            $purchase->purchase(1);

            $this->fail('Exception was not thrown');
        } catch (DomainException $e) {
            $this->assertSame(
                $before,
                $purchase->details()
            );
        }
    }

    public function test_all_failure_conditions_preserve_state(): void
    {
        $purchase = new ValidatedPurchase(1001);

        $purchase->purchase(5);

        $cases = [
            0 => 'Invalid purchase quantity',
            -1 => 'Invalid purchase quantity',
            16 => 'Insufficient stock',
            6 => 'Purchase amount limit exceeded',
        ];

        foreach ($cases as $quantity => $message) {
            $before = $purchase->details();

            try {
                $purchase->purchase($quantity);

                $this->fail('Exception was not thrown');
            } catch (
                InvalidArgumentException | DomainException $e
            ) {
                $this->assertSame(
                    $message,
                    $e->getMessage()
                );

                $this->assertSame(
                    $before,
                    $purchase->details()
                );
            }
        }
    }
}
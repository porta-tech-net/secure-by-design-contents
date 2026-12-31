<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\SecureByDesign\Step04\DomainConcept\Shared\Quantity;
use App\SecureByDesign\Step04\DomainConcept\Shared\OrderService as SharedOrderService;
use App\SecureByDesign\Step04\DomainConcept\Shared\RestockService as SharedRestockService;

use App\SecureByDesign\Step04\DomainConcept\Separated\OrderQuantity;
use App\SecureByDesign\Step04\DomainConcept\Separated\RestockQuantity;
use App\SecureByDesign\Step04\DomainConcept\Separated\OrderService as SeparatedOrderService;
use App\SecureByDesign\Step04\DomainConcept\Separated\RestockService as SeparatedRestockService;

use App\SecureByDesign\Step04\DomainConcept\SharedChanged\Quantity as ChangedSharedQuantity;
use App\SecureByDesign\Step04\DomainConcept\SharedChanged\OrderService as ChangedSharedOrderService;
use App\SecureByDesign\Step04\DomainConcept\SharedChanged\RestockService as ChangedSharedRestockService;

use App\SecureByDesign\Step04\DomainConcept\SeparatedChanged\OrderQuantity as ChangedOrderQuantity;
use App\SecureByDesign\Step04\DomainConcept\SeparatedChanged\RestockQuantity as ChangedRestockQuantity;
use App\SecureByDesign\Step04\DomainConcept\SeparatedChanged\OrderService as ChangedSeparatedOrderService;
use App\SecureByDesign\Step04\DomainConcept\SeparatedChanged\RestockService as ChangedSeparatedRestockService;

use InvalidArgumentException;
use TypeError;
use PHPUnit\Framework\TestCase;

class Step04DomainConceptTest extends TestCase
{
    public function test_normal_order_results_are_identical(): void
    {
        $shared = new SharedOrderService();
        $separated = new SeparatedOrderService();

        $this->assertSame(
            $shared->place(new Quantity(3)),
            $separated->place(new OrderQuantity(3))
        );
    }

    public function test_normal_restock_results_are_identical(): void
    {
        $shared = new SharedRestockService();
        $separated = new SeparatedRestockService();

        $this->assertSame(
            $shared->restock(new Quantity(5)),
            $separated->restock(new RestockQuantity(5))
        );
    }

    public function test_shared_quantity_can_be_used_for_both_operations(): void
    {
        $order = new SharedOrderService();
        $restock = new SharedRestockService();

        $quantity = new Quantity(7);

        $this->assertSame(
            13,
            $order->place($quantity)['available_stock']
        );

        $this->assertSame(
            27,
            $restock->restock($quantity)['available_stock']
        );
    }

    public function test_order_rejects_restock_quantity(): void
    {
        $service = new SeparatedOrderService();

        try {
            $service->place(new RestockQuantity(5));

            $this->fail('Restock quantity was accepted');
        } catch (TypeError $e) {
            $this->assertSame(
                20,
                $service->getAvailableStock()
            );
        }
    }

    public function test_restock_rejects_order_quantity(): void
    {
        $service = new SeparatedRestockService();

        try {
            $service->restock(new OrderQuantity(3));

            $this->fail('Order quantity was accepted');
        } catch (TypeError $e) {
            $this->assertSame(
                20,
                $service->getAvailableStock()
            );
        }
    }

    public function test_same_value_does_not_mean_same_domain_type(): void
    {
        $order = new OrderQuantity(7);
        $restock = new RestockQuantity(7);

        $this->assertSame(
            $order->value(),
            $restock->value()
        );

        $this->assertNotSame(
            get_class($order),
            get_class($restock)
        );
    }

    public function test_restock_requirement_change_is_supported(): void
    {
        $shared = new ChangedSharedRestockService();
        $separated = new ChangedSeparatedRestockService();

        $this->assertSame(
            120,
            $shared->restock(
                new ChangedSharedQuantity(100)
            )['available_stock']
        );

        $this->assertSame(
            120,
            $separated->restock(
                new ChangedRestockQuantity(100)
            )['available_stock']
        );
    }

    public function test_shared_design_accepts_unintended_order_quantity(): void
    {
        $service = new ChangedSharedOrderService();

        $result = $service->place(
            new ChangedSharedQuantity(15)
        );

        $this->assertSame(15, $result['ordered_quantity']);
        $this->assertSame(5, $result['available_stock']);
    }

    public function test_separated_design_preserves_order_constraint(): void
    {
        $service = new ChangedSeparatedOrderService();

        try {
            $service->place(
                new ChangedOrderQuantity(15)
            );

            $this->fail('Invalid order quantity was accepted');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(
                20,
                $service->getAvailableStock()
            );
        }
    }

    public function test_existing_valid_order_is_not_affected(): void
    {
        $shared = new ChangedSharedOrderService();
        $separated = new ChangedSeparatedOrderService();

        $this->assertSame(
            $shared->place(
                new ChangedSharedQuantity(10)
            ),
            $separated->place(
                new ChangedOrderQuantity(10)
            )
        );
    }

    public function test_order_boundary_after_requirement_change(): void
    {
        $this->assertSame(
            11,
            (new ChangedSharedQuantity(11))->value()
        );

        $this->expectException(InvalidArgumentException::class);

        new ChangedOrderQuantity(11);
    }

    public function test_restock_upper_boundary_after_requirement_change(): void
    {
        foreach (
            [
                ChangedSharedQuantity::class,
                ChangedRestockQuantity::class,
            ] as $class
        ) {
            $this->assertSame(
                100,
                (new $class(100))->value()
            );

            try {
                new $class(101);

                $this->fail('Invalid restock quantity was accepted');
            } catch (InvalidArgumentException $e) {
                $this->assertInstanceOf(
                    InvalidArgumentException::class,
                    $e
                );
            }
        }
    }
}
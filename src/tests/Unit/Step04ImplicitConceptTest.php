<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\SecureByDesign\Step04\DomainPrimitive\Immutable\OrderQuantity;
use App\SecureByDesign\Step04\ImplicitConcept\Implicit\OrderService as ImplicitOrderService;
use App\SecureByDesign\Step04\ImplicitConcept\Implicit\PricingService as ImplicitPricingService;
use App\SecureByDesign\Step04\ImplicitConcept\Implicit\ShippingService as ImplicitShippingService;
use App\SecureByDesign\Step04\ImplicitConcept\Explicit\CustomerId;
use App\SecureByDesign\Step04\ImplicitConcept\Explicit\OrderService as ExplicitOrderService;
use App\SecureByDesign\Step04\ImplicitConcept\Explicit\PricingService as ExplicitPricingService;
use App\SecureByDesign\Step04\ImplicitConcept\Explicit\ShippingService as ExplicitShippingService;
use InvalidArgumentException;
use TypeError;
use PHPUnit\Framework\TestCase;

class Step04ImplicitConceptTest extends TestCase
{
    public function test_normal_order_results_are_identical(): void
    {
        $implicit = new ImplicitOrderService();

        $explicit = new ExplicitOrderService();

        $this->assertSame(
            $implicit->place(5, 3),
            $explicit->place(
                new CustomerId(5),
                new OrderQuantity(3)
            )
        );
    }

    public function test_implicit_design_accepts_swapped_arguments(): void
    {
        $service = new ImplicitOrderService();

        $customerId = 5;
        $quantity = 3;

        $result = $service->place(
            $quantity,
            $customerId
        );

        $this->assertSame(3, $result['customer_id']);
        $this->assertSame(5, $result['quantity']);
        $this->assertSame(15, $result['available_stock']);
    }

    public function test_explicit_design_rejects_swapped_arguments(): void
    {
        $service = new ExplicitOrderService();

        try {
            $service->place(
                new OrderQuantity(3),
                new CustomerId(5)
            );

            $this->fail('Swapped arguments were accepted');
        } catch (TypeError $e) {
            $this->assertSame(
                20,
                $service->getAvailableStock()
            );
        }
    }

    public function test_explicit_design_rejects_raw_integers(): void
    {
        $service = new ExplicitOrderService();

        try {
            $service->place(5, 3);

            $this->fail('Raw integers were accepted');
        } catch (TypeError $e) {
            $this->assertSame(
                20,
                $service->getAvailableStock()
            );
        }
    }

    public function test_domain_primitive_is_shared_across_services(): void
    {
        $quantity = new OrderQuantity(3);

        $order = new ExplicitOrderService();
        $pricing = new ExplicitPricingService();
        $shipping = new ExplicitShippingService();

        $result = $order->place(
            new CustomerId(5),
            $quantity
        );

        $this->assertSame(17, $result['available_stock']);
        $this->assertSame(2400, $pricing->calculate($quantity));
        $this->assertSame(1500, $shipping->calculateWeight($quantity));
    }

    public function test_implicit_services_reject_invalid_quantities(): void
    {
        $order = new ImplicitOrderService();
        $pricing = new ImplicitPricingService();
        $shipping = new ImplicitShippingService();

        $operations = [
            fn () => $order->place(5, 11),
            fn () => $pricing->calculate(11),
            fn () => $shipping->calculateWeight(11),
        ];

        foreach ($operations as $operation) {
            try {
                $operation();

                $this->fail('Invalid quantity was accepted');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(
                    'Order quantity must be between 1 and 10',
                    $e->getMessage()
                );
            }
        }
    }

    public function test_explicit_services_reject_raw_quantities(): void
    {
        $pricing = new ExplicitPricingService();
        $shipping = new ExplicitShippingService();

        $operations = [
            fn () => $pricing->calculate(11),
            fn () => $shipping->calculateWeight(11),
        ];

        foreach ($operations as $operation) {
            try {
                $operation();

                $this->fail('Raw quantity was accepted');
            } catch (TypeError $e) {
                $this->assertInstanceOf(TypeError::class, $e);
            }
        }
    }

    public function test_stock_constraint_remains_in_order_service(): void
    {
        $service = new ExplicitOrderService();
        $customer = new CustomerId(5);

        $service->place($customer, new OrderQuantity(10));
        $service->place($customer, new OrderQuantity(7));

        try {
            $service->place(
                $customer,
                new OrderQuantity(5)
            );

            $this->fail('Insufficient stock was accepted');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(3, $service->getAvailableStock());
        }
    }

    public function test_explicit_reconstruction_remains_possible(): void
    {
        $service = new ExplicitOrderService();

        $customer = new CustomerId(5);
        $quantity = new OrderQuantity(3);

        $result = $service->place(
            new CustomerId($quantity->value()),
            new OrderQuantity($customer->value())
        );

        $this->assertSame(3, $result['customer_id']);
        $this->assertSame(5, $result['quantity']);
        $this->assertSame(15, $result['available_stock']);
    }
}
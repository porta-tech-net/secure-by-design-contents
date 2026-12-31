<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\SecureByDesign\Step04\DomainPrimitive\Primitive\OrderService;
use App\SecureByDesign\Step04\DomainPrimitive\Constrained\OrderQuantity as ConstrainedQuantity;
use App\SecureByDesign\Step04\DomainPrimitive\Immutable\OrderQuantity as ImmutableQuantity;
use InvalidArgumentException;
use Error;
use PHPUnit\Framework\TestCase;

class Step04DomainPrimitiveTest extends TestCase
{
    public function test_primitive_value_can_exist_outside_business_constraints(): void
    {
        $quantity = 11;

        $this->assertSame(11, $quantity);

        $service = new OrderService();

        try {
            $service->place($quantity);

            $this->fail('Invalid quantity was accepted');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(20, $service->getAvailableStock());
        }
    }

    public function test_valid_domain_primitive(): void
    {
        foreach ([1, 3, 10] as $value) {
            $quantity = new ConstrainedQuantity($value);

            $this->assertSame($value, $quantity->value());
        }
    }

    public function test_invalid_domain_primitive(): void
    {
        foreach ([0, -5, 11] as $value) {
            try {
                new ConstrainedQuantity($value);

                $this->fail('Invalid quantity was created');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(
                    'Order quantity must be between 1 and 10',
                    $e->getMessage()
                );
            }
        }
    }

    public function test_private_property_can_be_changed_by_constructor(): void
    {
        $quantity = new ConstrainedQuantity(3);

        $this->assertSame(3, $quantity->value());

        $quantity->__construct(7);

        $this->assertSame(7, $quantity->value());
    }

    public function test_readonly_property_cannot_be_reinitialized(): void
    {
        $quantity = new ImmutableQuantity(3);

        try {
            $quantity->__construct(7);

            $this->fail('Readonly property was modified');
        } catch (Error $e) {
            $this->assertSame(3, $quantity->value());
        }
    }

    public function test_new_immutable_object_does_not_change_original(): void
    {
        $original = new ImmutableQuantity(3);

        $new = new ImmutableQuantity(7);

        $this->assertSame(3, $original->value());
        $this->assertSame(7, $new->value());
        $this->assertNotSame($original, $new);
    }
}
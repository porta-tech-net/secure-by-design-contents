<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use InvalidArgumentException;
use DomainException;

use App\SecureByDesign\Step05\AccessorIntegrity\GetterSetter\ProductStock as GetterSetterStock;
use App\SecureByDesign\Step05\AccessorIntegrity\BusinessOperation\ProductStock as BusinessStock;

final class Step05AccessorIntegrityTest extends TestCase
{
    public function test_normal_sales_have_same_result(): void
    {
        $direct = new GetterSetterStock(1001, 20);
        $business = new BusinessStock(1001, 20);

        foreach ([5, 3, 7] as $quantity) {
            $direct->setSoldQuantity(
                $direct->getSoldQuantity() + $quantity
            );

            $business->sell($quantity);
        }

        $this->assertSame(
            $direct->details(),
            $business->details()
        );
    }

    public function test_setter_allows_negative_available_stock(): void
    {
        $stock = new GetterSetterStock(1001, 20);

        $stock->setSoldQuantity(25);

        $this->assertSame(
            -5,
            $stock->details()['available_quantity']
        );
    }

    public function test_setter_allows_sold_quantity_reduction(): void
    {
        $stock = new GetterSetterStock(1001, 20);

        $stock->setSoldQuantity(10);
        $stock->setSoldQuantity(3);

        $this->assertSame(
            3,
            $stock->details()['sold_quantity']
        );
    }

    public function test_setter_allows_initial_stock_change(): void
    {
        $stock = new GetterSetterStock(1001, 20);

        $stock->setInitialStock(100);

        $this->assertSame(
            100,
            $stock->details()['initial_stock']
        );
    }

    public function test_business_operation_rejects_excessive_sale(): void
    {
        $stock = new BusinessStock(1001, 20);

        $stock->sell(5);

        $before = $stock->details();

        try {
            $stock->sell(16);

            $this->fail('Exception was not thrown');
        } catch (DomainException $e) {
            $this->assertSame(
                $before,
                $stock->details()
            );
        }
    }

    public function test_invalid_sale_quantity_preserves_state(): void
    {
        $stock = new BusinessStock(1001, 20);

        $stock->sell(5);

        foreach ([0, -3] as $quantity) {
            $before = $stock->details();

            try {
                $stock->sell($quantity);

                $this->fail('Exception was not thrown');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(
                    $before,
                    $stock->details()
                );
            }
        }
    }

    public function test_stock_boundary(): void
    {
        $stock = new BusinessStock(1001, 20);

        $stock->sell(20);

        $this->assertSame(
            0,
            $stock->availableQuantity()
        );

        $before = $stock->details();

        try {
            $stock->sell(1);

            $this->fail('Exception was not thrown');
        } catch (DomainException $e) {
            $this->assertSame(
                $before,
                $stock->details()
            );
        }
    }

    public function test_unnecessary_operations_are_not_exposed(): void
    {
        $stock = new BusinessStock(1001, 20);

        foreach ([
            'setSoldQuantity',
            'setInitialStock',
            'cancelSale',
            'restock',
        ] as $method) {
            $this->assertFalse(
                method_exists($stock, $method)
            );
        }
    }
}
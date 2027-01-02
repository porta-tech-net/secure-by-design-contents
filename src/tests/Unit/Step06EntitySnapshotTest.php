<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\SecureByDesign\Step06\EntitySnapshot\Shared\Product;

use App\SecureByDesign\Step06\EntitySnapshot\LiveReference\Order
    as LiveOrder;

use App\SecureByDesign\Step06\EntitySnapshot\Snapshot\Order
    as SnapshotOrder;

use App\SecureByDesign\Step06\EntitySnapshot\Snapshot\ProductSnapshot;

use DateTimeImmutable;
use InvalidArgumentException;
use ReflectionClass;
use PHPUnit\Framework\TestCase;

final class Step06EntitySnapshotTest extends TestCase
{
    private function product(): Product
    {
        return new Product(
            productId: 1001,
            name: 'Keyboard',
            unitPrice: 1000
        );
    }

    private function date(
        string $time = '10:00:00'
    ): DateTimeImmutable {
        return new DateTimeImmutable(
            '2027-01-02 ' . $time
        );
    }

    private function liveOrder(
        Product $product,
        int $orderId = 1,
        string $time = '10:00:00'
    ): LiveOrder {
        return new LiveOrder(
            orderId: $orderId,
            product: $product,
            quantity: 3,
            orderedAt: $this->date($time)
        );
    }

    private function snapshotOrder(
        Product $product,
        int $orderId = 1,
        string $time = '10:00:00'
    ): SnapshotOrder {
        return new SnapshotOrder(
            orderId: $orderId,
            product: $product,
            quantity: 3,
            orderedAt: $this->date($time)
        );
    }

    public function test_initial_order_is_identical(): void
    {
        $product = $this->product();

        $live = $this->liveOrder($product);
        $snapshot = $this->snapshotOrder($product);

        $this->assertSame(
            $live->toArray(),
            $snapshot->toArray()
        );

        $this->assertSame(
            3000,
            $snapshot->total()
        );

        $this->assertSame(
            'Keyboard',
            $snapshot->toArray()['product_name']
        );

        $this->assertSame(
            1000,
            $snapshot->toArray()['unit_price']
        );
    }

    public function test_live_reference_reflects_price_changes(): void
    {
        $product = $this->product();

        $order = $this->liveOrder($product);

        $this->assertSame(
            3000,
            $order->total()
        );

        $product->changePrice(1500);

        $this->assertSame(
            4500,
            $order->total()
        );

        $this->assertSame(
            1500,
            $order->toArray()['unit_price']
        );
    }

    public function test_live_reference_reflects_name_changes(): void
    {
        $product = $this->product();

        $order = $this->liveOrder($product);

        $product->rename('Premium Keyboard');

        $this->assertSame(
            'Premium Keyboard',
            $order->toArray()['product_name']
        );
    }

    public function test_snapshot_preserves_original_price(): void
    {
        $product = $this->product();

        $order = $this->snapshotOrder($product);

        $before = $order->toArray();

        $product->changePrice(1500);

        $this->assertSame(
            1500,
            $product->unitPrice()
        );

        $this->assertSame(
            1000,
            $order->toArray()['unit_price']
        );

        $this->assertSame(
            3000,
            $order->total()
        );

        $this->assertSame(
            $before,
            $order->toArray()
        );
    }

    public function test_snapshot_preserves_original_name(): void
    {
        $product = $this->product();

        $order = $this->snapshotOrder($product);

        $before = $order->toArray();

        $product->rename('Premium Keyboard');

        $this->assertSame(
            'Premium Keyboard',
            $product->name()
        );

        $this->assertSame(
            'Keyboard',
            $order->toArray()['product_name']
        );

        $this->assertSame(
            $before,
            $order->toArray()
        );
    }

    public function test_orders_preserve_information_at_different_times(): void
    {
        $product = $this->product();

        $orderA = $this->snapshotOrder(
            $product,
            1,
            '10:00:00'
        );

        $product->changePrice(1500);
        $product->rename('Premium Keyboard');

        $orderB = $this->snapshotOrder(
            $product,
            2,
            '11:00:00'
        );

        $this->assertSame(
            3000,
            $orderA->total()
        );

        $this->assertSame(
            4500,
            $orderB->total()
        );

        $this->assertSame(
            'Keyboard',
            $orderA->toArray()['product_name']
        );

        $this->assertSame(
            'Premium Keyboard',
            $orderB->toArray()['product_name']
        );

        $this->assertSame(
            '2027-01-02 10:00:00',
            $orderA->toArray()['ordered_at']
        );

        $this->assertSame(
            '2027-01-02 11:00:00',
            $orderB->toArray()['ordered_at']
        );
    }

    public function test_multiple_orders_are_affected_differently(): void
    {
        $product = $this->product();

        $liveA = $this->liveOrder($product, 1);
        $snapshotA = $this->snapshotOrder($product, 1);

        $product->changePrice(1500);
        $product->rename('Premium Keyboard');

        $liveB = $this->liveOrder(
            $product,
            2,
            '11:00:00'
        );

        $snapshotB = $this->snapshotOrder(
            $product,
            2,
            '11:00:00'
        );

        $product->changePrice(800);

        $this->assertSame(
            2400,
            $liveA->total()
        );

        $this->assertSame(
            2400,
            $liveB->total()
        );

        $this->assertSame(
            3000,
            $snapshotA->total()
        );

        $this->assertSame(
            4500,
            $snapshotB->total()
        );
    }

    public function test_product_snapshot_is_independent_of_source(): void
    {
        $product = $this->product();

        $product->changePrice(800);
        $product->rename('Premium Keyboard');

        $snapshot = ProductSnapshot::fromProduct(
            $product
        );

        $before = $snapshot->toArray();

        $product->changePrice(2000);
        $product->rename('Gaming Keyboard');

        $this->assertSame(
            $before,
            $snapshot->toArray()
        );

        $this->assertSame(
            800,
            $snapshot->unitPrice()
        );

        $this->assertSame(
            'Premium Keyboard',
            $snapshot->name()
        );

        $this->assertSame(
            1001,
            $snapshot->productId()
        );

        $this->assertSame(
            2000,
            $product->unitPrice()
        );
    }

    public function test_product_snapshot_has_no_mutation_methods(): void
    {
        $snapshot = ProductSnapshot::fromProduct(
            $this->product()
        );

        foreach ([
            'changePrice',
            'rename',
            'setProductId',
            'setName',
            'setUnitPrice',
        ] as $method) {
            $this->assertFalse(
                method_exists($snapshot, $method)
            );
        }
    }

    public function test_product_snapshot_properties_are_readonly(): void
    {
        $reflection = new ReflectionClass(
            ProductSnapshot::class
        );

        $this->assertTrue(
            $reflection->isReadOnly()
        );

        $this->assertTrue(
            $reflection->isFinal()
        );

        $this->assertCount(
            3,
            $reflection->getProperties()
        );

        foreach (
            $reflection->getProperties() as $property
        ) {
            $this->assertTrue(
                $property->isReadOnly()
            );

            $this->assertFalse(
                $property->getType()->allowsNull()
            );
        }
    }

    public function test_product_snapshot_constructor_is_private(): void
    {
        $reflection = new ReflectionClass(
            ProductSnapshot::class
        );

        $this->assertTrue(
            $reflection->getConstructor()->isPrivate()
        );

        $this->assertTrue(
            $reflection
                ->getMethod('fromProduct')
                ->isPublic()
        );

        $this->assertTrue(
            $reflection
                ->getMethod('fromProduct')
                ->isStatic()
        );
    }

    public function test_invalid_product_price_is_rejected(): void
    {
        $product = $this->product();

        $before = $product->toArray();

        try {
            $product->changePrice(0);

            $this->fail(
                'Invalid price should have been rejected.'
            );
        } catch (InvalidArgumentException $e) {
            $this->assertSame(
                'Unit price must be positive.',
                $e->getMessage()
            );
        }

        $this->assertSame(
            $before,
            $product->toArray()
        );
    }

    public function test_invalid_product_name_is_rejected(): void
    {
        $product = $this->product();

        $before = $product->toArray();

        try {
            $product->rename('');

            $this->fail(
                'Invalid name should have been rejected.'
            );
        } catch (InvalidArgumentException $e) {
            $this->assertSame(
                'Product name is required.',
                $e->getMessage()
            );
        }

        $this->assertSame(
            $before,
            $product->toArray()
        );
    }

    public function test_invalid_order_quantity_is_rejected(): void
    {
        foreach ([
            LiveOrder::class,
            SnapshotOrder::class,
        ] as $class) {
            try {
                new $class(
                    orderId: 1,
                    product: $this->product(),
                    quantity: 0,
                    orderedAt: $this->date()
                );

                $this->fail(
                    'Invalid quantity should have been rejected.'
                );
            } catch (InvalidArgumentException $e) {
                $this->assertSame(
                    'Quantity must be positive.',
                    $e->getMessage()
                );
            }
        }
    }

    public function test_readonly_does_not_make_referenced_object_immutable(): void
    {
        $product = $this->product();

        $live = $this->liveOrder($product);
        $snapshot = $this->snapshotOrder($product);

        $liveReflection = new ReflectionClass(
            LiveOrder::class
        );

        $snapshotReflection = new ReflectionClass(
            SnapshotOrder::class
        );

        $this->assertTrue(
            $liveReflection->isReadOnly()
        );

        $this->assertTrue(
            $snapshotReflection->isReadOnly()
        );

        $this->assertSame(
            3000,
            $live->total()
        );

        $this->assertSame(
            3000,
            $snapshot->total()
        );

        $product->changePrice(1500);

        $this->assertSame(
            4500,
            $live->total()
        );

        $this->assertSame(
            3000,
            $snapshot->total()
        );
    }
}
<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\SecureByDesign\Step06\PartialImmutability\Mutable\Order
    as MutableOrder;

use App\SecureByDesign\Step06\PartialImmutability\PartiallyImmutable\Order
    as ImmutableOrder;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use Error;
use ReflectionClass;
use ReflectionMethod;
use PHPUnit\Framework\TestCase;

final class Step06PartialImmutabilityTest extends TestCase
{
    private function orderArguments(): array
    {
        return [
            'orderId' => 1,
            'productId' => 1001,
            'unitPrice' => 1000,
            'quantity' => 3,
            'orderedAt' => new DateTimeImmutable(
                '2027-01-02 10:00:00'
            ),
        ];
    }

    private function mutableOrder(): MutableOrder
    {
        return new MutableOrder(
            ...$this->orderArguments()
        );
    }

    private function immutableOrder(): ImmutableOrder
    {
        return new ImmutableOrder(
            ...$this->orderArguments()
        );
    }

    public function test_initial_state_is_identical(): void
    {
        $mutable = $this->mutableOrder();
        $immutable = $this->immutableOrder();

        $this->assertSame(
            $mutable->toArray(),
            $immutable->toArray()
        );

        $this->assertSame(
            'pending',
            $immutable->toArray()['status']
        );

        $this->assertSame(
            3000,
            $immutable->total()
        );
    }

    public function test_normal_payment_and_shipment_are_identical(): void
    {
        $mutable = $this->mutableOrder();
        $immutable = $this->immutableOrder();

        $mutable->pay();
        $immutable->pay();

        $this->assertSame(
            $mutable->toArray(),
            $immutable->toArray()
        );

        $this->assertSame(
            'paid',
            $immutable->toArray()['status']
        );

        $mutable->ship();
        $immutable->ship();

        $this->assertSame(
            $mutable->toArray(),
            $immutable->toArray()
        );

        $this->assertSame(
            'shipped',
            $immutable->toArray()['status']
        );

        $this->assertSame(
            3000,
            $immutable->total()
        );
    }

    public function test_normal_cancellation_is_identical(): void
    {
        $mutable = $this->mutableOrder();
        $immutable = $this->immutableOrder();

        $mutable->cancel();
        $immutable->cancel();

        $this->assertSame(
            $mutable->toArray(),
            $immutable->toArray()
        );

        $this->assertSame(
            'cancelled',
            $immutable->toArray()['status']
        );
    }

    public function test_shipment_before_payment_is_rejected(): void
    {
        foreach ([
            $this->mutableOrder(),
            $this->immutableOrder(),
        ] as $order) {
            $before = $order->toArray();

            try {
                $order->ship();

                $this->fail(
                    'Shipment should have been rejected.'
                );
            } catch (DomainException $e) {
                $this->assertSame(
                    'Order cannot be shipped.',
                    $e->getMessage()
                );
            }

            $this->assertSame(
                $before,
                $order->toArray()
            );
        }
    }

    public function test_invalid_quantity_is_rejected(): void
    {
        foreach ([
            MutableOrder::class,
            ImmutableOrder::class,
        ] as $class) {
            $arguments = $this->orderArguments();
            $arguments['quantity'] = 0;

            try {
                new $class(...$arguments);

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

    public function test_invalid_unit_price_is_rejected(): void
    {
        foreach ([
            MutableOrder::class,
            ImmutableOrder::class,
        ] as $class) {
            $arguments = $this->orderArguments();
            $arguments['unitPrice'] = -1000;

            try {
                new $class(...$arguments);

                $this->fail(
                    'Invalid unit price should have been rejected.'
                );
            } catch (InvalidArgumentException $e) {
                $this->assertSame(
                    'Unit price must be positive.',
                    $e->getMessage()
                );
            }
        }
    }

    public function test_mutable_order_allows_amount_changes_after_shipment(): void
    {
        $order = $this->mutableOrder();

        $order->pay();
        $order->ship();

        $this->assertSame(
            3000,
            $order->total()
        );

        $order->setUnitPrice(1500);
        $order->setQuantity(5);

        $this->assertSame(
            7500,
            $order->total()
        );

        $this->assertSame(
            'shipped',
            $order->toArray()['status']
        );
    }

    public function test_mutable_order_allows_identity_changes_after_shipment(): void
    {
        $order = $this->mutableOrder();

        $order->pay();
        $order->ship();

        $order->setOrderId(999);
        $order->setProductId(2002);

        $order->setOrderedAt(
            new DateTimeImmutable(
                '2027-01-01 09:00:00'
            )
        );

        $result = $order->toArray();

        $this->assertSame(
            999,
            $result['order_id']
        );

        $this->assertSame(
            2002,
            $result['product_id']
        );

        $this->assertSame(
            '2027-01-01 09:00:00',
            $result['ordered_at']
        );

        $this->assertSame(
            'shipped',
            $result['status']
        );
    }

    public function test_partially_immutable_order_has_no_setters(): void
    {
        $order = $this->immutableOrder();

        foreach ([
            'setOrderId',
            'setProductId',
            'setUnitPrice',
            'setQuantity',
            'setOrderedAt',
        ] as $method) {
            $this->assertFalse(
                method_exists($order, $method)
            );
        }
    }

    public function test_constructor_cannot_reinitialize_immutable_properties(): void
    {
        $order = $this->immutableOrder();

        $order->pay();
        $order->ship();

        $before = $order->toArray();

        $arguments = $this->orderArguments();
        $arguments['orderId'] = 999;

        try {
            $order->__construct(...$arguments);

            $this->fail(
                'Reinitialization should have been rejected.'
            );
        } catch (Error $e) {
            $this->assertStringContainsString(
                'readonly property',
                $e->getMessage()
            );
        }

        $this->assertSame(
            $before,
            $order->toArray()
        );
    }

    public function test_invalid_transitions_after_shipment_are_rejected(): void
    {
        foreach ([
            $this->mutableOrder(),
            $this->immutableOrder(),
        ] as $order) {
            $order->pay();
            $order->ship();

            $before = $order->toArray();

            foreach ([
                'pay' => 'Order cannot be paid.',
                'ship' => 'Order cannot be shipped.',
                'cancel' => 'Order cannot be cancelled.',
            ] as $method => $message) {
                try {
                    $order->$method();

                    $this->fail(
                        'Invalid transition should have been rejected.'
                    );
                } catch (DomainException $e) {
                    $this->assertSame(
                        $message,
                        $e->getMessage()
                    );
                }

                $this->assertSame(
                    $before,
                    $order->toArray()
                );
            }
        }
    }

    public function test_mutable_property_count_is_reduced(): void
    {
        $mutable = new ReflectionClass(
            MutableOrder::class
        );

        $immutable = new ReflectionClass(
            ImmutableOrder::class
        );

        $mutableProperties = array_filter(
            $mutable->getProperties(),
            fn ($property) => !$property->isReadOnly()
        );

        $immutableProperties = array_filter(
            $immutable->getProperties(),
            fn ($property) => !$property->isReadOnly()
        );

        $this->assertCount(
            6,
            $mutableProperties
        );

        $this->assertCount(
            1,
            $immutableProperties
        );

        $this->assertSame(
            ['status'],
            array_values(
                array_map(
                    fn ($property) => $property->getName(),
                    $immutableProperties
                )
            )
        );
    }

    public function test_public_method_count_is_reduced(): void
    {
        $mutable = new ReflectionClass(
            MutableOrder::class
        );

        $immutable = new ReflectionClass(
            ImmutableOrder::class
        );

        $this->assertCount(
            11,
            $mutable->getMethods(
                ReflectionMethod::IS_PUBLIC
            )
        );

        $this->assertCount(
            6,
            $immutable->getMethods(
                ReflectionMethod::IS_PUBLIC
            )
        );
    }
}
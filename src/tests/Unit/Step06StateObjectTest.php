<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\SecureByDesign\Step06\StateObject\EnumBased\Order
    as EnumOrder;

use App\SecureByDesign\Step06\StateObject\ObjectBased\Order
    as ObjectOrder;

use App\SecureByDesign\Step06\StateObject\ObjectBased\States\PendingState;
use App\SecureByDesign\Step06\StateObject\ObjectBased\States\PaidState;
use App\SecureByDesign\Step06\StateObject\ObjectBased\States\ShippedState;
use App\SecureByDesign\Step06\StateObject\ObjectBased\States\CancelledState;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use ArgumentCountError;
use ReflectionClass;
use PHPUnit\Framework\TestCase;

final class Step06StateObjectTest extends TestCase
{
    private function date(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable(
            '2027-01-02 ' . $time
        );
    }

    private function orders(): array
    {
        $arguments = [
            'orderId' => 1,
            'total' => 3000,
            'orderedAt' => $this->date('10:00:00'),
        ];

        return [
            new EnumOrder(...$arguments),
            new ObjectOrder(...$arguments),
        ];
    }

    private function paidOrders(): array
    {
        $orders = $this->orders();

        foreach ($orders as $order) {
            $order->pay(
                'PAY-001',
                $this->date('11:00:00')
            );
        }

        return $orders;
    }

    private function shippedOrders(): array
    {
        $orders = $this->paidOrders();

        foreach ($orders as $order) {
            $order->ship(
                'TRACK-001',
                $this->date('12:00:00')
            );
        }

        return $orders;
    }

    private function assertRejected(
        EnumOrder|ObjectOrder $order,
        callable $operation,
        string $exceptionClass,
        string $message
    ): void {
        $before = $order->toArray();

        try {
            $operation($order);

            $this->fail(
                'Operation should have been rejected.'
            );
        } catch (\Exception $e) {
            $this->assertInstanceOf(
                $exceptionClass,
                $e
            );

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

    public function test_initial_state_is_identical(): void
    {
        [$enum, $object] = $this->orders();

        $this->assertSame(
            $enum->toArray(),
            $object->toArray()
        );

        $this->assertSame(
            'pending',
            $object->toArray()['status']
        );

        $this->assertInstanceOf(
            PendingState::class,
            $object->state()
        );
    }

    public function test_normal_payment_is_identical(): void
    {
        [$enum, $object] = $this->paidOrders();

        $this->assertSame(
            $enum->toArray(),
            $object->toArray()
        );

        $this->assertSame(
            'paid',
            $object->toArray()['status']
        );

        $this->assertSame(
            'PAY-001',
            $object->toArray()['payment_id']
        );

        $this->assertInstanceOf(
            PaidState::class,
            $object->state()
        );
    }

    public function test_normal_shipment_is_identical(): void
    {
        [$enum, $object] = $this->shippedOrders();

        $this->assertSame(
            $enum->toArray(),
            $object->toArray()
        );

        $this->assertSame(
            'shipped',
            $object->toArray()['status']
        );

        $this->assertSame(
            'TRACK-001',
            $object->toArray()['tracking_number']
        );

        $this->assertSame(
            'PAY-001',
            $object->toArray()['payment_id']
        );

        $this->assertInstanceOf(
            ShippedState::class,
            $object->state()
        );
    }

    public function test_normal_cancellation_is_identical(): void
    {
        [$enum, $object] = $this->orders();

        foreach ([$enum, $object] as $order) {
            $order->cancel(
                'Customer request',
                $this->date('10:30:00')
            );
        }

        $this->assertSame(
            $enum->toArray(),
            $object->toArray()
        );

        $this->assertSame(
            'cancelled',
            $object->toArray()['status']
        );

        $this->assertSame(
            'Customer request',
            $object->toArray()['cancellation_reason']
        );

        $this->assertInstanceOf(
            CancelledState::class,
            $object->state()
        );
    }

    public function test_shipment_before_payment_is_rejected(): void
    {
        foreach ($this->orders() as $order) {
            $this->assertRejected(
                $order,
                fn ($order) => $order->ship(
                    'TRACK-001',
                    $this->date('12:00:00')
                ),
                DomainException::class,
                'Order cannot be shipped.'
            );
        }
    }

    public function test_empty_payment_id_is_rejected(): void
    {
        foreach ($this->orders() as $order) {
            $this->assertRejected(
                $order,
                fn ($order) => $order->pay(
                    '',
                    $this->date('11:00:00')
                ),
                InvalidArgumentException::class,
                'Payment ID is required.'
            );
        }
    }

    public function test_payment_before_order_creation_is_rejected(): void
    {
        foreach ($this->orders() as $order) {
            $this->assertRejected(
                $order,
                fn ($order) => $order->pay(
                    'PAY-001',
                    $this->date('09:00:00')
                ),
                DomainException::class,
                'Payment cannot precede order creation.'
            );
        }
    }

    public function test_empty_tracking_number_is_rejected(): void
    {
        foreach ($this->paidOrders() as $order) {
            $this->assertRejected(
                $order,
                fn ($order) => $order->ship(
                    '',
                    $this->date('12:00:00')
                ),
                InvalidArgumentException::class,
                'Tracking number is required.'
            );
        }
    }

    public function test_shipment_before_payment_time_is_rejected(): void
    {
        foreach ($this->paidOrders() as $order) {
            $this->assertRejected(
                $order,
                fn ($order) => $order->ship(
                    'TRACK-001',
                    $this->date('10:30:00')
                ),
                DomainException::class,
                'Shipment cannot precede payment.'
            );
        }
    }

    public function test_empty_cancellation_reason_is_rejected(): void
    {
        foreach ($this->orders() as $order) {
            $this->assertRejected(
                $order,
                fn ($order) => $order->cancel(
                    '',
                    $this->date('10:30:00')
                ),
                InvalidArgumentException::class,
                'Cancellation reason is required.'
            );
        }
    }

    public function test_cancellation_before_order_creation_is_rejected(): void
    {
        foreach ($this->orders() as $order) {
            $this->assertRejected(
                $order,
                fn ($order) => $order->cancel(
                    'Customer request',
                    $this->date('09:00:00')
                ),
                DomainException::class,
                'Cancellation cannot precede order creation.'
            );
        }
    }

    public function test_invalid_transitions_after_shipment_are_rejected(): void
    {
        foreach ($this->shippedOrders() as $order) {
            $this->assertRejected(
                $order,
                fn ($order) => $order->pay(
                    'PAY-002',
                    $this->date('13:00:00')
                ),
                DomainException::class,
                'Order cannot be paid.'
            );

            $this->assertRejected(
                $order,
                fn ($order) => $order->ship(
                    'TRACK-002',
                    $this->date('13:00:00')
                ),
                DomainException::class,
                'Order cannot be shipped.'
            );

            $this->assertRejected(
                $order,
                fn ($order) => $order->cancel(
                    'Customer request',
                    $this->date('13:00:00')
                ),
                DomainException::class,
                'Order cannot be cancelled.'
            );
        }
    }

    public function test_invalid_transitions_after_cancellation_are_rejected(): void
    {
        foreach ($this->orders() as $order) {
            $order->cancel(
                'Customer request',
                $this->date('10:30:00')
            );

            $this->assertRejected(
                $order,
                fn ($order) => $order->pay(
                    'PAY-001',
                    $this->date('11:00:00')
                ),
                DomainException::class,
                'Order cannot be paid.'
            );

            $this->assertRejected(
                $order,
                fn ($order) => $order->ship(
                    'TRACK-001',
                    $this->date('12:00:00')
                ),
                DomainException::class,
                'Order cannot be shipped.'
            );

            $this->assertRejected(
                $order,
                fn ($order) => $order->cancel(
                    'Another reason',
                    $this->date('11:00:00')
                ),
                DomainException::class,
                'Order cannot be cancelled.'
            );
        }
    }

    public function test_failed_operation_preserves_state_object(): void
    {
        [, $order] = $this->orders();

        $pendingState = $order->state();

        $this->assertRejected(
            $order,
            fn ($order) => $order->pay(
                '',
                $this->date('11:00:00')
            ),
            InvalidArgumentException::class,
            'Payment ID is required.'
        );

        $this->assertSame(
            $pendingState,
            $order->state()
        );

        $order->pay(
            'PAY-001',
            $this->date('11:00:00')
        );

        $paidState = $order->state();

        $this->assertRejected(
            $order,
            fn ($order) => $order->ship(
                '',
                $this->date('12:00:00')
            ),
            InvalidArgumentException::class,
            'Tracking number is required.'
        );

        $this->assertSame(
            $paidState,
            $order->state()
        );
    }

    public function test_successful_transition_replaces_state_object(): void
    {
        [, $order] = $this->orders();

        $pending = $order->state();

        $order->pay(
            'PAY-001',
            $this->date('11:00:00')
        );

        $paid = $order->state();

        $this->assertNotSame(
            $pending,
            $paid
        );

        $this->assertInstanceOf(
            PendingState::class,
            $pending
        );

        $this->assertInstanceOf(
            PaidState::class,
            $paid
        );

        $order->ship(
            'TRACK-001',
            $this->date('12:00:00')
        );

        $shipped = $order->state();

        $this->assertNotSame(
            $paid,
            $shipped
        );

        $this->assertInstanceOf(
            ShippedState::class,
            $shipped
        );

        $this->assertSame(
            'paid',
            $paid->status()->value
        );
    }

    public function test_state_specific_operations_are_limited(): void
    {
        $states = [
            PendingState::class => [
                'pay' => true,
                'ship' => false,
                'cancel' => true,
            ],
            PaidState::class => [
                'pay' => false,
                'ship' => true,
                'cancel' => false,
            ],
            ShippedState::class => [
                'pay' => false,
                'ship' => false,
                'cancel' => false,
            ],
            CancelledState::class => [
                'pay' => false,
                'ship' => false,
                'cancel' => false,
            ],
        ];

        foreach ($states as $class => $operations) {
            foreach ($operations as $method => $exists) {
                $this->assertSame(
                    $exists,
                    method_exists($class, $method)
                );
            }
        }
    }

    public function test_incomplete_paid_state_cannot_be_created(): void
    {
        $this->expectException(
            ArgumentCountError::class
        );

        new PaidState();
    }

    public function test_inconsistent_shipped_state_cannot_be_created(): void
    {
        $this->expectException(
            DomainException::class
        );

        $this->expectExceptionMessage(
            'Shipment cannot precede payment.'
        );

        new ShippedState(
            'PAY-001',
            $this->date('11:00:00'),
            'TRACK-001',
            $this->date('10:30:00')
        );
    }

    public function test_order_property_count_is_reduced(): void
    {
        $enum = new ReflectionClass(
            EnumOrder::class
        );

        $object = new ReflectionClass(
            ObjectOrder::class
        );

        $this->assertCount(
            10,
            $enum->getProperties()
        );

        $this->assertCount(
            4,
            $object->getProperties()
        );
    }

    public function test_nullable_property_count_is_reduced(): void
    {
        $enum = new ReflectionClass(
            EnumOrder::class
        );

        $object = new ReflectionClass(
            ObjectOrder::class
        );

        $nullableEnum = array_filter(
            $enum->getProperties(),
            fn ($property) =>
                $property->getType()?->allowsNull() ?? true
        );

        $nullableObject = array_filter(
            $object->getProperties(),
            fn ($property) =>
                $property->getType()?->allowsNull() ?? true
        );

        $this->assertCount(
            6,
            $nullableEnum
        );

        $this->assertCount(
            0,
            $nullableObject
        );
    }

    public function test_state_specific_property_counts(): void
    {
        $states = [
            PendingState::class => 0,
            PaidState::class => 2,
            ShippedState::class => 4,
            CancelledState::class => 2,
        ];

        foreach ($states as $class => $count) {
            $reflection = new ReflectionClass(
                $class
            );

            $this->assertCount(
                $count,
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
    }
}
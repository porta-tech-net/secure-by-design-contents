<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\SecureByDesign\Step06\EntityRelay\SingleEntity\Order
    as SingleOrder;

use App\SecureByDesign\Step06\EntityRelay\Relay\Order
    as RelayOrder;

use App\SecureByDesign\Step06\EntityRelay\Relay\Payment;
use App\SecureByDesign\Step06\EntityRelay\Relay\Shipment;
use App\SecureByDesign\Step06\EntityRelay\Relay\ProductReturn;
use App\SecureByDesign\Step06\EntityRelay\Relay\Cancellation;
use App\SecureByDesign\Step06\EntityRelay\Relay\OrderWorkflow;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use ReflectionClass;
use TypeError;
use PHPUnit\Framework\TestCase;

final class Step06EntityRelayTest extends TestCase
{
    private function date(
        string $time = '2027-01-02 10:00:00'
    ): DateTimeImmutable {
        return new DateTimeImmutable($time);
    }

    private function arguments(): array
    {
        return [
            'orderId' => 1,
            'productId' => 1001,
            'quantity' => 3,
            'unitPrice' => 1000,
            'orderedAt' => $this->date(),
        ];
    }

    private function orders(): array
    {
        return [
            new SingleOrder(...$this->arguments()),
            new OrderWorkflow(
                new RelayOrder(...$this->arguments())
            ),
        ];
    }

    private function paidOrders(): array
    {
        $orders = $this->orders();

        foreach ($orders as $order) {
            $order->pay(
                'PAY-001',
                $this->date('2027-01-02 11:00:00')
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
                $this->date('2027-01-02 12:00:00')
            );
        }

        return $orders;
    }

    private function returnedOrders(): array
    {
        $orders = $this->shippedOrders();

        foreach ($orders as $order) {
            $order->returnOrder(
                'RETURN-001',
                'Defective product',
                $this->date('2027-01-03 10:00:00')
            );
        }

        return $orders;
    }

    private function cancelledOrders(): array
    {
        $orders = $this->orders();

        foreach ($orders as $order) {
            $order->cancel(
                'Customer request',
                $this->date('2027-01-02 10:30:00')
            );
        }

        return $orders;
    }

    private function assertRejected(
        SingleOrder|OrderWorkflow $order,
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

    public function test_initial_order_is_identical(): void
    {
        [$single, $relay] = $this->orders();

        $this->assertSame(
            $single->toArray(),
            $relay->toArray()
        );

        $this->assertSame(
            'pending',
            $relay->status()->value
        );

        $this->assertSame(
            3000,
            $relay->total()
        );

        $this->assertNull($relay->payment());
        $this->assertNull($relay->shipment());
        $this->assertNull($relay->productReturn());
        $this->assertNull($relay->cancellation());
    }

    public function test_normal_payment_is_identical(): void
    {
        [$single, $relay] = $this->paidOrders();

        $this->assertSame(
            $single->toArray(),
            $relay->toArray()
        );

        $this->assertSame(
            'paid',
            $relay->status()->value
        );

        $this->assertInstanceOf(
            Payment::class,
            $relay->payment()
        );

        $this->assertSame(
            [
                'order_id' => 1,
                'amount' => 3000,
                'payment_id' => 'PAY-001',
                'paid_at' => '2027-01-02 11:00:00',
            ],
            $relay->payment()->toArray()
        );
    }

    public function test_normal_shipment_is_identical(): void
    {
        [$single, $relay] = $this->shippedOrders();

        $this->assertSame(
            $single->toArray(),
            $relay->toArray()
        );

        $this->assertSame(
            'shipped',
            $relay->status()->value
        );

        $this->assertInstanceOf(
            Shipment::class,
            $relay->shipment()
        );

        $this->assertSame(
            [
                'order_id' => 1,
                'payment_id' => 'PAY-001',
                'tracking_number' => 'TRACK-001',
                'shipped_at' => '2027-01-02 12:00:00',
            ],
            $relay->shipment()->toArray()
        );
    }

    public function test_normal_return_is_identical(): void
    {
        [$single, $relay] = $this->returnedOrders();

        $this->assertSame(
            $single->toArray(),
            $relay->toArray()
        );

        $this->assertSame(
            'returned',
            $relay->status()->value
        );

        $this->assertInstanceOf(
            ProductReturn::class,
            $relay->productReturn()
        );

        $this->assertSame(
            [
                'order_id' => 1,
                'tracking_number' => 'TRACK-001',
                'return_id' => 'RETURN-001',
                'return_reason' => 'Defective product',
                'returned_at' => '2027-01-03 10:00:00',
            ],
            $relay->productReturn()->toArray()
        );
    }

    public function test_normal_cancellation_is_identical(): void
    {
        [$single, $relay] = $this->cancelledOrders();

        $this->assertSame(
            $single->toArray(),
            $relay->toArray()
        );

        $this->assertSame(
            'cancelled',
            $relay->status()->value
        );

        $this->assertInstanceOf(
            Cancellation::class,
            $relay->cancellation()
        );

        $this->assertSame(
            [
                'order_id' => 1,
                'cancellation_reason' => 'Customer request',
                'cancelled_at' => '2027-01-02 10:30:00',
            ],
            $relay->cancellation()->toArray()
        );

        $this->assertNull($relay->payment());
        $this->assertNull($relay->shipment());
        $this->assertNull($relay->productReturn());
    }

    public function test_shipment_and_return_before_payment_are_rejected(): void
    {
        foreach ($this->orders() as $order) {
            $this->assertRejected(
                $order,
                fn ($order) => $order->ship(
                    'TRACK-001',
                    $this->date('2027-01-02 12:00:00')
                ),
                DomainException::class,
                'Order cannot be shipped.'
            );

            $this->assertRejected(
                $order,
                fn ($order) => $order->returnOrder(
                    'RETURN-001',
                    'Defective product',
                    $this->date('2027-01-03 10:00:00')
                ),
                DomainException::class,
                'Order cannot be returned.'
            );
        }
    }

    public function test_duplicate_payment_and_cancellation_are_rejected(): void
    {
        foreach ($this->paidOrders() as $order) {
            $this->assertRejected(
                $order,
                fn ($order) => $order->pay(
                    'PAY-002',
                    $this->date('2027-01-02 11:30:00')
                ),
                DomainException::class,
                'Order cannot be paid.'
            );

            $this->assertRejected(
                $order,
                fn ($order) => $order->cancel(
                    'Customer request',
                    $this->date('2027-01-02 11:30:00')
                ),
                DomainException::class,
                'Order cannot be cancelled.'
            );
        }
    }

    public function test_invalid_return_information_is_rejected(): void
    {
        foreach ($this->shippedOrders() as $order) {
            $this->assertRejected(
                $order,
                fn ($order) => $order->returnOrder(
                    '',
                    'Defective product',
                    $this->date('2027-01-03 10:00:00')
                ),
                InvalidArgumentException::class,
                'Return ID is required.'
            );

            $this->assertRejected(
                $order,
                fn ($order) => $order->returnOrder(
                    'RETURN-001',
                    '',
                    $this->date('2027-01-03 10:00:00')
                ),
                InvalidArgumentException::class,
                'Return reason is required.'
            );

            $this->assertRejected(
                $order,
                fn ($order) => $order->returnOrder(
                    'RETURN-001',
                    'Defective product',
                    $this->date('2027-01-02 11:30:00')
                ),
                DomainException::class,
                'Return cannot precede shipment.'
            );
        }
    }

    public function test_operations_after_return_are_rejected(): void
    {
        foreach ($this->returnedOrders() as $order) {
            $this->assertTerminalOperationsRejected(
                $order
            );
        }
    }

    public function test_operations_after_cancellation_are_rejected(): void
    {
        foreach ($this->cancelledOrders() as $order) {
            $this->assertTerminalOperationsRejected(
                $order
            );
        }
    }

    private function assertTerminalOperationsRejected(
        SingleOrder|OrderWorkflow $order
    ): void {
        $date = $this->date(
            '2027-01-03 11:00:00'
        );

        $operations = [
            [
                fn ($order) => $order->pay(
                    'PAY-002',
                    $date
                ),
                'Order cannot be paid.',
            ],
            [
                fn ($order) => $order->ship(
                    'TRACK-002',
                    $date
                ),
                'Order cannot be shipped.',
            ],
            [
                fn ($order) => $order->returnOrder(
                    'RETURN-002',
                    'Another reason',
                    $date
                ),
                'Order cannot be returned.',
            ],
            [
                fn ($order) => $order->cancel(
                    'Customer request',
                    $date
                ),
                'Order cannot be cancelled.',
            ],
        ];

        foreach ($operations as [$operation, $message]) {
            $this->assertRejected(
                $order,
                $operation,
                DomainException::class,
                $message
            );
        }
    }

    public function test_payment_preserves_original_order(): void
    {
        [, $relay] = $this->orders();

        $originalOrder = $relay->order();
        $before = $originalOrder->toArray();

        $relay->pay(
            'PAY-001',
            $this->date('2027-01-02 11:00:00')
        );

        $this->assertSame(
            $originalOrder,
            $relay->order()
        );

        $this->assertSame(
            $before,
            $relay->order()->toArray()
        );

        $this->assertSame(
            3000,
            $relay->total()
        );
    }

    public function test_shipment_preserves_order_and_payment(): void
    {
        [, $relay] = $this->paidOrders();

        $originalOrder = $relay->order();
        $originalPayment = $relay->payment();

        $orderBefore = $originalOrder->toArray();
        $paymentBefore = $originalPayment->toArray();

        $relay->ship(
            'TRACK-001',
            $this->date('2027-01-02 12:00:00')
        );

        $this->assertSame(
            $originalOrder,
            $relay->order()
        );

        $this->assertSame(
            $originalPayment,
            $relay->payment()
        );

        $this->assertSame(
            $orderBefore,
            $relay->order()->toArray()
        );

        $this->assertSame(
            $paymentBefore,
            $relay->payment()->toArray()
        );
    }

    public function test_return_preserves_all_previous_entities(): void
    {
        [, $relay] = $this->shippedOrders();

        $originalOrder = $relay->order();
        $originalPayment = $relay->payment();
        $originalShipment = $relay->shipment();

        $orderBefore = $originalOrder->toArray();
        $paymentBefore = $originalPayment->toArray();
        $shipmentBefore = $originalShipment->toArray();

        $relay->returnOrder(
            'RETURN-001',
            'Defective product',
            $this->date('2027-01-03 10:00:00')
        );

        $this->assertSame(
            $originalOrder,
            $relay->order()
        );

        $this->assertSame(
            $originalPayment,
            $relay->payment()
        );

        $this->assertSame(
            $originalShipment,
            $relay->shipment()
        );

        $this->assertSame(
            $orderBefore,
            $relay->order()->toArray()
        );

        $this->assertSame(
            $paymentBefore,
            $relay->payment()->toArray()
        );

        $this->assertSame(
            $shipmentBefore,
            $relay->shipment()->toArray()
        );
    }

    public function test_failed_return_preserves_existing_entities(): void
    {
        [, $relay] = $this->shippedOrders();

        $originalOrder = $relay->order();
        $originalPayment = $relay->payment();
        $originalShipment = $relay->shipment();

        $this->assertRejected(
            $relay,
            fn ($order) => $order->returnOrder(
                '',
                'Defective product',
                $this->date('2027-01-03 10:00:00')
            ),
            InvalidArgumentException::class,
            'Return ID is required.'
        );

        $this->assertSame(
            $originalOrder,
            $relay->order()
        );

        $this->assertSame(
            $originalPayment,
            $relay->payment()
        );

        $this->assertSame(
            $originalShipment,
            $relay->shipment()
        );

        $this->assertNull(
            $relay->productReturn()
        );
    }

    public function test_entity_types_restrict_business_sequence(): void
    {
        [, $relay] = $this->paidOrders();

        try {
            Shipment::fromPayment(
                $relay->order(),
                'TRACK-001',
                $this->date('2027-01-02 12:00:00')
            );

            $this->fail(
                'Shipment requires a Payment.'
            );
        } catch (TypeError $e) {
            $this->assertStringContainsString(
                'Payment',
                $e->getMessage()
            );
        }

        try {
            ProductReturn::fromShipment(
                $relay->payment(),
                'RETURN-001',
                'Defective product',
                $this->date('2027-01-03 10:00:00')
            );

            $this->fail(
                'Return requires a Shipment.'
            );
        } catch (TypeError $e) {
            $this->assertStringContainsString(
                'Shipment',
                $e->getMessage()
            );
        }
    }

    public function test_completed_entities_have_no_workflow_operations(): void
    {
        $classes = [
            RelayOrder::class,
            Payment::class,
            Shipment::class,
            ProductReturn::class,
            Cancellation::class,
        ];

        foreach ($classes as $class) {
            foreach ([
                'pay',
                'ship',
                'returnOrder',
                'cancel',
            ] as $method) {
                $this->assertFalse(
                    method_exists($class, $method)
                );
            }
        }
    }

    public function test_relay_entities_are_readonly(): void
    {
        $classes = [
            RelayOrder::class,
            Payment::class,
            Shipment::class,
            ProductReturn::class,
            Cancellation::class,
        ];

        foreach ($classes as $class) {
            $reflection = new ReflectionClass(
                $class
            );

            $this->assertTrue(
                $reflection->isFinal()
            );

            $this->assertTrue(
                $reflection->isReadOnly()
            );

            foreach (
                $reflection->getProperties() as $property
            ) {
                $this->assertTrue(
                    $property->isReadOnly()
                );
            }
        }

        $workflow = new ReflectionClass(
            OrderWorkflow::class
        );

        $this->assertFalse(
            $workflow->isReadOnly()
        );
    }

    public function test_property_counts_are_distributed(): void
    {
        $classes = [
            SingleOrder::class => 15,
            RelayOrder::class => 5,
            Payment::class => 4,
            Shipment::class => 4,
            ProductReturn::class => 5,
            Cancellation::class => 3,
            OrderWorkflow::class => 5,
        ];

        foreach ($classes as $class => $count) {
            $reflection = new ReflectionClass(
                $class
            );

            $this->assertCount(
                $count,
                $reflection->getProperties()
            );
        }
    }

    public function test_nullable_property_counts_are_reduced(): void
    {
        $classes = [
            SingleOrder::class => 9,
            RelayOrder::class => 0,
            Payment::class => 0,
            Shipment::class => 0,
            ProductReturn::class => 0,
            Cancellation::class => 0,
            OrderWorkflow::class => 4,
        ];

        foreach ($classes as $class => $count) {
            $reflection = new ReflectionClass(
                $class
            );

            $nullable = array_filter(
                $reflection->getProperties(),
                fn ($property) =>
                    $property->getType()?->allowsNull()
                    ?? true
            );

            $this->assertCount(
                $count,
                $nullable
            );
        }
    }

    public function test_public_factory_allows_detached_duplicate_payment(): void
    {
        [, $relay] = $this->returnedOrders();

        $originalPayment = $relay->payment();
        $before = $relay->toArray();

        $duplicate = Payment::fromOrder(
            $relay->order(),
            'PAY-999',
            $this->date('2027-01-03 12:00:00')
        );

        $this->assertNotSame(
            $originalPayment,
            $duplicate
        );

        $this->assertSame(
            1,
            $duplicate->orderId()
        );

        $this->assertSame(
            'PAY-999',
            $duplicate->paymentId()
        );

        $this->assertSame(
            'PAY-001',
            $relay->payment()->paymentId()
        );

        $this->assertSame(
            $before,
            $relay->toArray()
        );
    }

    public function test_another_workflow_allows_duplicate_processing(): void
    {
        [, $relay] = $this->returnedOrders();

        $before = $relay->toArray();

        $another = new OrderWorkflow(
            $relay->order()
        );

        $another->pay(
            'PAY-888',
            $this->date('2027-01-03 13:00:00')
        );

        $this->assertSame(
            $relay->order(),
            $another->order()
        );

        $this->assertSame(
            'returned',
            $relay->status()->value
        );

        $this->assertSame(
            'paid',
            $another->status()->value
        );

        $this->assertSame(
            'PAY-001',
            $relay->payment()->paymentId()
        );

        $this->assertSame(
            'PAY-888',
            $another->payment()->paymentId()
        );

        $this->assertSame(
            $before,
            $relay->toArray()
        );
    }
}
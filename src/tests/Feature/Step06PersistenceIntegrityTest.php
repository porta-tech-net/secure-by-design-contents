<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\SecureByDesign\Step06\PersistenceIntegrity\Shared\Order;

use App\SecureByDesign\Step06\PersistenceIntegrity\Unprotected\OrderRepository
    as UnprotectedRepository;

use App\SecureByDesign\Step06\PersistenceIntegrity\Conditional\OrderRepository
    as ConditionalRepository;

use App\SecureByDesign\Step06\PersistenceIntegrity\Conditional\ConcurrentUpdateException;

use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class Step06PersistenceIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private const TABLE = 'step06_persistence_orders';

    private function repositories(): array
    {
        return [
            new UnprotectedRepository(),
            new ConditionalRepository(),
        ];
    }

    private function createOrder(
        UnprotectedRepository|ConditionalRepository $repository,
        int $orderId = 1
    ): Order {
        $repository->insert(
            Order::create(
                orderId: $orderId,
                total: 3000
            )
        );

        return $repository->find($orderId);
    }

    private function assertConcurrentUpdateRejected(
        ConditionalRepository $repository,
        Order $order
    ): void {
        try {
            $repository->save($order);

            $this->fail(
                'Concurrent update should have been rejected.'
            );
        } catch (ConcurrentUpdateException $e) {
            $this->assertSame(
                'Order update condition was not satisfied.',
                $e->getMessage()
            );
        }
    }

    public function test_initial_order_is_identical(): void
    {
        foreach ($this->repositories() as $index => $repository) {
            $orderId = $index + 1;

            $order = $this->createOrder(
                $repository,
                $orderId
            );

            $this->assertSame(
                [
                    'order_id' => $orderId,
                    'total' => 3000,
                    'status' => 'pending',
                    'payment_id' => null,
                    'cancellation_reason' => null,
                ],
                $order->toArray()
            );
        }
    }

    public function test_normal_payment_is_identical(): void
    {
        foreach ($this->repositories() as $index => $repository) {
            $orderId = $index + 1;

            $order = $this->createOrder(
                $repository,
                $orderId
            );

            $order->pay('PAY-001');

            $repository->save($order);

            $saved = $repository->find($orderId);

            $this->assertSame(
                $order->toArray(),
                $saved->toArray()
            );

            $this->assertSame(
                'paid',
                $saved->status()->value
            );

            $this->assertSame(
                'PAY-001',
                $saved->toArray()['payment_id']
            );
        }
    }

    public function test_normal_cancellation_is_identical(): void
    {
        foreach ($this->repositories() as $index => $repository) {
            $orderId = $index + 1;

            $order = $this->createOrder(
                $repository,
                $orderId
            );

            $order->cancel('Customer request');

            $repository->save($order);

            $saved = $repository->find($orderId);

            $this->assertSame(
                $order->toArray(),
                $saved->toArray()
            );

            $this->assertSame(
                'cancelled',
                $saved->status()->value
            );

            $this->assertSame(
                'Customer request',
                $saved->toArray()['cancellation_reason']
            );
        }
    }

    public function test_same_id_produces_different_instances(): void
    {
        $repository = new UnprotectedRepository();

        $orderA = $this->createOrder($repository);
        $orderB = $repository->find(1);

        $this->assertNotSame(
            $orderA,
            $orderB
        );

        $this->assertSame(
            $orderA->orderId(),
            $orderB->orderId()
        );

        $this->assertSame(
            $orderA->toArray(),
            $orderB->toArray()
        );
    }

    public function test_paid_entity_rejects_cancellation(): void
    {
        $repository = new UnprotectedRepository();

        $order = $this->createOrder($repository);

        $order->pay('PAY-001');

        $before = $order->toArray();

        try {
            $order->cancel('Customer request');

            $this->fail(
                'Paid order cannot be cancelled.'
            );
        } catch (DomainException $e) {
            $this->assertSame(
                'Order cannot be cancelled.',
                $e->getMessage()
            );
        }

        $this->assertSame(
            $before,
            $order->toArray()
        );
    }

    public function test_unprotected_update_allows_paid_order_to_be_overwritten(): void
    {
        $repository = new UnprotectedRepository();

        $orderA = $this->createOrder($repository);
        $orderB = $repository->find(1);

        $orderA->pay('PAY-001');
        $orderB->cancel('Customer request');

        $repository->save($orderA);

        $this->assertSame(
            'paid',
            $repository->find(1)->status()->value
        );

        $repository->save($orderB);

        $saved = $repository->find(1);

        $this->assertSame(
            'cancelled',
            $saved->status()->value
        );

        $this->assertNull(
            $saved->toArray()['payment_id']
        );

        $this->assertSame(
            'Customer request',
            $saved->toArray()['cancellation_reason']
        );
    }

    public function test_unprotected_update_allows_cancelled_order_to_be_overwritten(): void
    {
        $repository = new UnprotectedRepository();

        $orderA = $this->createOrder($repository);
        $orderB = $repository->find(1);

        $orderA->cancel('Customer request');
        $orderB->pay('PAY-001');

        $repository->save($orderA);

        $this->assertSame(
            'cancelled',
            $repository->find(1)->status()->value
        );

        $repository->save($orderB);

        $saved = $repository->find(1);

        $this->assertSame(
            'paid',
            $saved->status()->value
        );

        $this->assertSame(
            'PAY-001',
            $saved->toArray()['payment_id']
        );

        $this->assertNull(
            $saved->toArray()['cancellation_reason']
        );
    }

    public function test_conditional_update_rejects_overwriting_paid_order(): void
    {
        $repository = new ConditionalRepository();

        $orderA = $this->createOrder($repository);
        $orderB = $repository->find(1);

        $orderA->pay('PAY-001');
        $orderB->cancel('Customer request');

        $repository->save($orderA);

        $this->assertConcurrentUpdateRejected(
            $repository,
            $orderB
        );

        $saved = $repository->find(1);

        $this->assertSame(
            'paid',
            $saved->status()->value
        );

        $this->assertSame(
            'PAY-001',
            $saved->toArray()['payment_id']
        );

        $this->assertNull(
            $saved->toArray()['cancellation_reason']
        );
    }

    public function test_conditional_update_rejects_overwriting_cancelled_order(): void
    {
        $repository = new ConditionalRepository();

        $orderA = $this->createOrder($repository);
        $orderB = $repository->find(1);

        $orderA->cancel('Customer request');
        $orderB->pay('PAY-001');

        $repository->save($orderA);

        $this->assertConcurrentUpdateRejected(
            $repository,
            $orderB
        );

        $saved = $repository->find(1);

        $this->assertSame(
            'cancelled',
            $saved->status()->value
        );

        $this->assertNull(
            $saved->toArray()['payment_id']
        );

        $this->assertSame(
            'Customer request',
            $saved->toArray()['cancellation_reason']
        );
    }

    public function test_failed_save_preserves_database_state(): void
    {
        $repository = new ConditionalRepository();

        $orderA = $this->createOrder($repository);
        $orderB = $repository->find(1);

        $orderA->pay('PAY-001');

        $repository->save($orderA);

        $before = $repository->find(1)->toArray();

        $orderB->cancel('Customer request');

        $this->assertConcurrentUpdateRejected(
            $repository,
            $orderB
        );

        $after = $repository->find(1)->toArray();

        $this->assertSame(
            $before,
            $after
        );

        $this->assertSame(
            'cancelled',
            $orderB->status()->value
        );

        $this->assertSame(
            'paid',
            $after['status']
        );

        $this->assertNotSame(
            $orderB->toArray(),
            $after
        );
    }

    public function test_fresh_entity_rejects_invalid_operation(): void
    {
        $repository = new ConditionalRepository();

        $order = $this->createOrder($repository);

        $order->pay('PAY-001');

        $repository->save($order);

        $freshOrder = $repository->find(1);

        $before = $freshOrder->toArray();

        try {
            $freshOrder->cancel('Customer request');

            $this->fail(
                'Fresh paid order cannot be cancelled.'
            );
        } catch (DomainException $e) {
            $this->assertSame(
                'Order cannot be cancelled.',
                $e->getMessage()
            );
        }

        $this->assertSame(
            $before,
            $freshOrder->toArray()
        );

        $this->assertSame(
            $before,
            $repository->find(1)->toArray()
        );
    }

    public function test_pending_order_update_is_rejected(): void
    {
        $repository = new ConditionalRepository();

        $order = $this->createOrder($repository);

        $this->expectException(
            DomainException::class
        );

        $this->expectExceptionMessage(
            'Pending orders cannot be updated.'
        );

        $repository->save($order);
    }

    public function test_paid_order_cannot_be_inserted(): void
    {
        $repository = new ConditionalRepository();

        $order = Order::create(
            orderId: 1,
            total: 3000
        );

        $order->pay('PAY-001');

        try {
            $repository->insert($order);

            $this->fail(
                'Only pending orders can be inserted.'
            );
        } catch (DomainException $e) {
            $this->assertSame(
                'Only pending orders can be inserted.',
                $e->getMessage()
            );
        }

        $this->assertDatabaseMissing(
            self::TABLE,
            ['id' => 1]
        );
    }

    public function test_repeated_save_is_rejected(): void
    {
        $repository = new ConditionalRepository();

        $order = $this->createOrder($repository);

        $order->pay('PAY-001');

        $repository->save($order);

        $before = $repository->find(1)->toArray();

        $this->assertConcurrentUpdateRejected(
            $repository,
            $order
        );

        $this->assertSame(
            $before,
            $repository->find(1)->toArray()
        );
    }

    public function test_update_of_deleted_order_is_rejected(): void
    {
        $repository = new ConditionalRepository();

        $order = $this->createOrder($repository);

        DB::table(self::TABLE)
            ->where('id', 1)
            ->delete();

        $order->pay('PAY-001');

        $this->assertConcurrentUpdateRejected(
            $repository,
            $order
        );

        $this->assertDatabaseMissing(
            self::TABLE,
            ['id' => 1]
        );
    }

    public function test_inconsistent_database_state_cannot_be_restored(): void
    {
        $repository = new ConditionalRepository();

        $this->createOrder($repository);

        DB::table(self::TABLE)
            ->where('id', 1)
            ->update([
                'status' => 'paid',
                'payment_id' => null,
            ]);

        $this->expectException(
            DomainException::class
        );

        $this->expectExceptionMessage(
            'Order state is inconsistent.'
        );

        $repository->find(1);
    }

    public function test_direct_database_update_bypasses_transition_rules(): void
    {
        $repository = new ConditionalRepository();

        $order = $this->createOrder($repository);

        $order->pay('PAY-001');

        $repository->save($order);

        $this->assertSame(
            'paid',
            $repository->find(1)->status()->value
        );

        DB::table(self::TABLE)
            ->where('id', 1)
            ->update([
                'status' => 'cancelled',
                'payment_id' => null,
                'cancellation_reason' => 'Direct update',
            ]);

        $restored = $repository->find(1);

        $this->assertSame(
            'cancelled',
            $restored->status()->value
        );

        $this->assertNull(
            $restored->toArray()['payment_id']
        );

        $this->assertSame(
            'Direct update',
            $restored->toArray()['cancellation_reason']
        );
    }

    public function test_unprotected_repository_bypasses_conditional_update_rules(): void
    {
        $conditional = new ConditionalRepository();
        $unprotected = new UnprotectedRepository();

        $orderA = $this->createOrder($conditional);
        $orderB = $unprotected->find(1);

        $orderA->pay('PAY-001');
        $orderB->cancel('Customer request');

        $conditional->save($orderA);

        $this->assertSame(
            'paid',
            $conditional->find(1)->status()->value
        );

        $unprotected->save($orderB);

        $saved = $conditional->find(1);

        $this->assertSame(
            'cancelled',
            $saved->status()->value
        );

        $this->assertNull(
            $saved->toArray()['payment_id']
        );

        $this->assertSame(
            'Customer request',
            $saved->toArray()['cancellation_reason']
        );
    }
}
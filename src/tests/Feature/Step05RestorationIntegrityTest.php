<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use DomainException;

use App\SecureByDesign\Step05\RestorationIntegrity\Unchecked\Order as UncheckedOrder;
use App\SecureByDesign\Step05\RestorationIntegrity\Validated\Order as ValidatedOrder;
use App\SecureByDesign\Step05\RestorationIntegrity\Persistence\OrderRepository;

final class Step05RestorationIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function insertOrder(
        int $id,
        string $status
    ): void {
        DB::table('step05_orders')->insert([
            'id' => $id,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_normal_creation_has_same_result(): void
    {
        $this->assertSame(
            UncheckedOrder::create(1)->details(),
            ValidatedOrder::create(1)->details()
        );
    }

    public function test_normal_restoration_has_same_result(): void
    {
        $this->assertSame(
            UncheckedOrder::restore(1, 'shipped')->details(),
            ValidatedOrder::restore(1, 'shipped')->details()
        );
    }

    public function test_unchecked_restoration_allows_invalid_id(): void
    {
        $order = UncheckedOrder::restore(
            -1,
            'paid'
        );

        $this->assertSame(
            -1,
            $order->details()['order_id']
        );
    }

    public function test_validated_restoration_rejects_invalid_id(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        ValidatedOrder::restore(-1, 'paid');
    }

    public function test_unchecked_restoration_allows_unknown_status(): void
    {
        $order = UncheckedOrder::restore(
            1,
            'unknown'
        );

        $this->assertSame(
            'unknown',
            $order->details()['status']
        );
    }

    public function test_validated_restoration_rejects_unknown_status(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        ValidatedOrder::restore(1, 'unknown');
    }

    public function test_repository_restores_entity(): void
    {
        $this->insertOrder(2, 'shipped');

        $order = (new OrderRepository())->find(2);

        $this->assertInstanceOf(
            ValidatedOrder::class,
            $order
        );

        $this->assertSame([
            'order_id' => 2,
            'status' => 'shipped',
        ], $order->details());
    }

    public function test_restored_entity_rejects_invalid_operations(): void
    {
        $this->insertOrder(2, 'shipped');

        $order = (new OrderRepository())->find(2);

        $before = $order->details();

        foreach (['pay', 'cancel'] as $operation) {
            try {
                $order->$operation();

                $this->fail('Exception was not thrown');
            } catch (DomainException $e) {
                $this->assertSame(
                    $before,
                    $order->details()
                );
            }
        }
    }

    public function test_restored_entity_allows_valid_operations(): void
    {
        $this->insertOrder(8, 'pending');

        $order = (new OrderRepository())->find(8);

        $order->pay();
        $order->ship();

        $this->assertSame(
            'shipped',
            $order->details()['status']
        );

        $this->assertDatabaseHas('step05_orders', [
            'id' => 8,
            'status' => 'pending',
        ]);
    }

    public function test_restoration_cannot_detect_invalid_history(): void
    {
        $this->insertOrder(4, 'pending');

        DB::table('step05_orders')
            ->where('id', 4)
            ->update([
                'status' => 'shipped',
            ]);

        $order = (new OrderRepository())->find(4);

        $this->assertSame(
            'shipped',
            $order->details()['status']
        );
    }

    public function test_public_restore_allows_arbitrary_valid_status(): void
    {
        $order = ValidatedOrder::restore(
            999,
            'shipped'
        );

        $this->assertSame([
            'order_id' => 999,
            'status' => 'shipped',
        ], $order->details());

        $this->assertDatabaseMissing('step05_orders', [
            'id' => 999,
        ]);
    }

    public function test_repository_returns_null_for_missing_order(): void
    {
        $this->assertNull(
            (new OrderRepository())->find(999)
        );
    }
}
<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use DomainException;
use TypeError;

use App\SecureByDesign\Step05\PersistenceIntegrity\Direct\OrderRecord;
use App\SecureByDesign\Step05\PersistenceIntegrity\Domain\OrderRepository;
use App\SecureByDesign\Step05\StateTransition\Restricted\Order;

final class Step05PersistenceIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_normal_persistence(): void
    {
        $repository = new OrderRepository();

        $direct = OrderRecord::create([
            'id' => 1,
            'status' => 'pending',
        ]);

        $direct->status = 'paid';
        $direct->save();

        $direct->status = 'shipped';
        $direct->save();

        $order = new Order(2);

        $repository->save($order);

        $order->pay();
        $repository->save($order);

        $order->ship();
        $repository->save($order);

        $this->assertDatabaseHas('step05_orders', [
            'id' => 1,
            'status' => 'shipped',
        ]);

        $this->assertDatabaseHas('step05_orders', [
            'id' => 2,
            'status' => 'shipped',
        ]);
    }

    public function test_direct_model_allows_invalid_transition(): void
    {
        $record = OrderRecord::create([
            'id' => 3,
            'status' => 'pending',
        ]);

        $record->status = 'shipped';
        $record->save();

        $this->assertDatabaseHas('step05_orders', [
            'id' => 3,
            'status' => 'shipped',
        ]);
    }

    public function test_entity_rejects_invalid_transition(): void
    {
        $repository = new OrderRepository();

        $order = new Order(4);

        $repository->save($order);

        try {
            $order->ship();
            $repository->save($order);

            $this->fail('Exception was not thrown');
        } catch (DomainException $e) {
            $this->assertDatabaseHas('step05_orders', [
                'id' => 4,
                'status' => 'pending',
            ]);
        }
    }

    public function test_cancelled_order_cannot_be_paid(): void
    {
        $repository = new OrderRepository();

        $order = new Order(5);

        $order->cancel();

        $repository->save($order);

        try {
            $order->pay();
            $repository->save($order);

            $this->fail('Exception was not thrown');
        } catch (DomainException $e) {
            $this->assertDatabaseHas('step05_orders', [
                'id' => 5,
                'status' => 'cancelled',
            ]);
        }
    }

    public function test_repository_rejects_array(): void
    {
        $this->expectException(TypeError::class);

        (new OrderRepository())->save([
            'order_id' => 6,
            'status' => 'shipped',
        ]);
    }

    public function test_repository_rejects_eloquent_model(): void
    {
        $this->expectException(TypeError::class);

        (new OrderRepository())->save(
            new OrderRecord()
        );
    }

    public function test_direct_database_update_bypasses_entity(): void
    {
        $repository = new OrderRepository();

        $repository->save(new Order(7));

        DB::table('step05_orders')
            ->where('id', 7)
            ->update([
                'status' => 'shipped',
            ]);

        $this->assertDatabaseHas('step05_orders', [
            'id' => 7,
            'status' => 'shipped',
        ]);
    }

    public function test_repository_allows_stale_state_overwrite(): void
    {
        $repository = new OrderRepository();

        $current = new Order(8);

        $current->pay();
        $current->ship();

        $repository->save($current);

        $this->assertDatabaseHas('step05_orders', [
            'id' => 8,
            'status' => 'shipped',
        ]);

        $repository->save(new Order(8));

        $this->assertDatabaseHas('step05_orders', [
            'id' => 8,
            'status' => 'pending',
        ]);
    }
}
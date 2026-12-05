<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\Step01Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Step01CancelOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (
            config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database')
                !== ':memory:'
        ) {
            throw new \RuntimeException(
                'Use an in-memory SQLite database for this test.'
            );
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(Step01Seeder::class);
    }

    public function test_customer_can_cancel_own_order(): void
    {
        $customer = User::where(
            'email',
            'customer-a@example.com'
        )->firstOrFail();

        $this->actingAs($customer)
            ->postJson(
                '/step01/restricted-customer-centric/orders/1001/cancel',
                [
                    'customer_id' => 2,
                    'status' => 'shipped',
                    'quantity' => 999,
                ]
            )
            ->assertOk()
            ->assertJson([
                'order_id' => 1001,
                'status' => 'cancelled',
            ]);

        $this->assertDatabaseHas('orders', [
            'id' => 1001,
            'customer_id' => 1,
            'quantity' => 2,
            'status' => 'cancelled',
        ]);
    }

    public function test_customer_cannot_cancel_other_customer_order(): void
    {
        $customer = User::where(
            'email',
            'customer-a@example.com'
        )->firstOrFail();

        $this->actingAs($customer)
            ->postJson(
                '/step01/restricted-customer-centric/orders/1003/cancel',
                [
                    'customer_id' => 2,
                ]
            )
            ->assertNotFound();

        $this->assertDatabaseHas('orders', [
            'id' => 1003,
            'customer_id' => 2,
            'status' => 'ordered',
        ]);
    }

    public function test_customer_cannot_cancel_missing_order(): void
    {
        $customer = User::where(
            'email',
            'customer-a@example.com'
        )->firstOrFail();

        $this->actingAs($customer)
            ->postJson(
                '/step01/restricted-customer-centric/orders/9999/cancel'
            )
            ->assertNotFound();
    }

    public function test_guest_cannot_cancel_order(): void
    {
        $this->postJson(
            '/step01/restricted-customer-centric/orders/1001/cancel'
        )->assertUnauthorized();

        $this->assertDatabaseHas('orders', [
            'id' => 1001,
            'status' => 'ordered',
        ]);
    }
}
<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\Step02Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Step02SharedCustomerModelTest extends TestCase
{
    use RefreshDatabase;

    private const ORDER_TYPES = [
        'normal',
        'reservation',
        'subscription',
        'reorder',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(Step02Seeder::class);
    }

    private function customer(string $name): User
    {
        return User::query()
            ->where(
                'email',
                "step02-customer-{$name}@example.com"
            )
            ->firstOrFail();
    }

    private function endpoint(string $orderType): string
    {
        return "/step02/shared-customer-model/orders/{$orderType}";
    }

    public function test_deferred_payment_rules(): void
    {
        $expected = [
            'a' => 201,
            'b' => 403,
            'c' => 403,
            'd' => 403,
            'e' => 201,
        ];

        foreach (self::ORDER_TYPES as $orderType) {
            $expected['e'] = match ($orderType) {
                'normal', 'subscription' => 403,
                'reservation', 'reorder' => 201,
            };

            foreach ($expected as $name => $status) {
                $customer = $this->customer($name);

                $this->actingAs($customer)
                    ->postJson($this->endpoint($orderType), [
                        'product_name' => 'Keyboard',
                        'quantity' => 2,
                        'payment_method' => 'deferred',
                    ])
                    ->assertStatus($status)
                    ->assertJsonPath('success', $status === 201);

                if ($status === 201) {
                    $this->assertDatabaseHas(
                        'step02_shared_orders',
                        [
                            'customer_id' => $customer->id,
                            'order_type' => $orderType,
                            'payment_method' => 'deferred',
                        ]
                    );
                } else {
                    $this->assertDatabaseMissing(
                        'step02_shared_orders',
                        [
                            'customer_id' => $customer->id,
                            'order_type' => $orderType,
                        ]
                    );
                }
            }
        }

        $this->assertDatabaseCount(
            'step02_shared_orders',
            6
        );
    }

    public function test_prepaid_orders_are_allowed(): void
    {
        foreach (self::ORDER_TYPES as $orderType) {
            foreach (['a', 'b', 'c', 'd', 'e'] as $name) {
                $this->actingAs($this->customer($name))
                    ->postJson($this->endpoint($orderType), [
                        'product_name' => 'Keyboard',
                        'quantity' => 2,
                        'payment_method' => 'prepaid',
                    ])
                    ->assertStatus(201);
            }
        }

        $this->assertDatabaseCount(
            'step02_shared_orders',
            20
        );
    }

    public function test_customer_cannot_override_credit_information(): void
    {
        foreach (self::ORDER_TYPES as $orderType) {
            $this->actingAs($this->customer('b'))
                ->postJson($this->endpoint($orderType), [
                    'product_name' => 'Keyboard',
                    'quantity' => 2,
                    'payment_method' => 'deferred',
                    'customer_id' => $this->customer('a')->id,
                    'credit_rating' => 100,
                    'deferred_payment_allowed' => true,
                ])
                ->assertStatus(403);
        }

        $this->assertDatabaseCount(
            'step02_shared_orders',
            0
        );
    }

    public function test_order_uses_authenticated_customer(): void
    {
        $customer = $this->customer('b');

        $this->actingAs($customer)
            ->postJson($this->endpoint('normal'), [
                'product_name' => 'Keyboard',
                'quantity' => 2,
                'payment_method' => 'prepaid',
                'customer_id' => $this->customer('a')->id,
                'status' => 'shipped',
            ])
            ->assertStatus(201)
            ->assertJsonPath('order.customer_id', $customer->id)
            ->assertJsonPath('order.status', 'ordered');

        $this->assertDatabaseHas(
            'step02_shared_orders',
            [
                'customer_id' => $customer->id,
                'status' => 'ordered',
            ]
        );
    }

    public function test_guest_cannot_place_order(): void
    {
        $this->postJson($this->endpoint('normal'), [
            'product_name' => 'Keyboard',
            'quantity' => 2,
            'payment_method' => 'prepaid',
        ])->assertStatus(401);

        $this->assertDatabaseCount(
            'step02_shared_orders',
            0
        );
    }

    public function test_inconsistent_credit_rules_after_policy_change(): void
    {
        $customer = $this->customer('e');

        $results = [];

        foreach (self::ORDER_TYPES as $orderType) {
            $response = $this->actingAs($customer)
                ->postJson($this->endpoint($orderType), [
                    'product_name' => 'Keyboard',
                    'quantity' => 2,
                    'payment_method' => 'deferred',
                ]);

            $results[$orderType] = $response->status();
        }

        dump($results);

        $this->assertSame([
            'normal' => 403,
            'reservation' => 201,
            'subscription' => 403,
            'reorder' => 201,
        ], $results);

        $this->assertDatabaseCount(
            'step02_shared_orders',
            2
        );

        foreach (['reservation', 'reorder'] as $orderType) {
            $this->assertDatabaseHas(
                'step02_shared_orders',
                [
                    'customer_id' => $customer->id,
                    'order_type' => $orderType,
                    'payment_method' => 'deferred',
                ]
            );
        }

        foreach (['normal', 'subscription'] as $orderType) {
            $this->assertDatabaseMissing(
                'step02_shared_orders',
                [
                    'customer_id' => $customer->id,
                    'order_type' => $orderType,
                ]
            );
        }
    }
}
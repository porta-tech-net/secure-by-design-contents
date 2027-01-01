<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use DomainException;

use App\SecureByDesign\Step05\StateTransition\Unrestricted\Order as UnrestrictedOrder;
use App\SecureByDesign\Step05\StateTransition\Restricted\Order as RestrictedOrder;

final class Step05StateTransitionTest extends TestCase
{
    private function createOrder(
        string $class,
        string $state
    ): object {
        $order = new $class(100);

        switch ($state) {
            case 'paid':
                $order->pay();
                break;

            case 'shipped':
                $order->pay();
                $order->ship();
                break;

            case 'cancelled':
                $order->cancel();
                break;
        }

        return $order;
    }

    public function test_normal_transition_has_same_result(): void
    {
        $unrestricted = new UnrestrictedOrder(1);
        $restricted = new RestrictedOrder(1);

        $unrestricted->pay();
        $unrestricted->ship();

        $restricted->pay();
        $restricted->ship();

        $this->assertSame(
            $unrestricted->details(),
            $restricted->details()
        );
    }

    public function test_unrestricted_order_allows_all_operations(): void
    {
        $targets = [
            'pay' => 'paid',
            'ship' => 'shipped',
            'cancel' => 'cancelled',
        ];

        foreach ([
            'pending',
            'paid',
            'shipped',
            'cancelled',
        ] as $state) {
            foreach ($targets as $operation => $target) {
                $order = $this->createOrder(
                    UnrestrictedOrder::class,
                    $state
                );

                $order->$operation();

                $this->assertSame(
                    $target,
                    $order->details()['status']
                );
            }
        }
    }

    public function test_restricted_order_allows_only_valid_transitions(): void
    {
        $allowed = [
            'pending' => [
                'pay' => 'paid',
                'cancel' => 'cancelled',
            ],
            'paid' => [
                'ship' => 'shipped',
            ],
            'shipped' => [],
            'cancelled' => [],
        ];

        $accepted = 0;
        $rejected = 0;

        foreach ($allowed as $state => $operations) {
            foreach ([
                'pay',
                'ship',
                'cancel',
            ] as $operation) {
                $order = $this->createOrder(
                    RestrictedOrder::class,
                    $state
                );

                $before = $order->details();

                if (isset($operations[$operation])) {
                    $order->$operation();

                    $this->assertSame(
                        $operations[$operation],
                        $order->details()['status']
                    );

                    $accepted++;

                    continue;
                }

                try {
                    $order->$operation();

                    $this->fail(
                        'Invalid transition was allowed'
                    );
                } catch (DomainException $e) {
                    $this->assertSame(
                        $before,
                        $order->details()
                    );

                    $rejected++;
                }
            }
        }

        $this->assertSame(3, $accepted);
        $this->assertSame(9, $rejected);
    }

    public function test_public_methods_are_identical(): void
    {
        $this->assertSame(
            get_class_methods(new UnrestrictedOrder(1)),
            get_class_methods(new RestrictedOrder(1))
        );
    }
}
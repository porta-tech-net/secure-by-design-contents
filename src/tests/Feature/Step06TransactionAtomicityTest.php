<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\SecureByDesign\Step06\TransactionAtomicity\Shared\ProductStock;
use App\SecureByDesign\Step06\TransactionAtomicity\Shared\StockRepository;
use App\SecureByDesign\Step06\TransactionAtomicity\Shared\OrderRepository;
use App\SecureByDesign\Step06\TransactionAtomicity\Shared\OrderProcessor;

use App\SecureByDesign\Step06\TransactionAtomicity\WithoutTransaction\OrderService
    as WithoutTransactionService;

use App\SecureByDesign\Step06\TransactionAtomicity\WithTransaction\OrderService
    as WithTransactionService;

use DomainException;
use InvalidArgumentException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class Step06TransactionAtomicityTest extends TestCase
{
    use RefreshDatabase;

    private const STOCKS = 'step06_atomicity_stocks';

    private const ORDERS = 'step06_atomicity_orders';

    private const PRODUCT_ID = 1001;

    private const INITIAL_STOCK = 20;

    private const TRIGGER = 'step06_atomicity_fail_stock_update';

    private StockRepository $stocks;

    private OrderRepository $orders;

    private OrderProcessor $processor;

    private WithoutTransactionService $without;

    private WithTransactionService $with;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stocks = new StockRepository();

        $this->orders = new OrderRepository();

        $this->processor = new OrderProcessor(
            $this->orders,
            $this->stocks
        );

        $this->without = new WithoutTransactionService(
            $this->processor
        );

        $this->with = new WithTransactionService(
            $this->processor
        );

        $this->resetData();
    }

    private function resetData(): void
    {
        $this->removeFailureTrigger();

        DB::table(self::ORDERS)->delete();

        DB::table(self::STOCKS)->delete();

        DB::table(self::STOCKS)->insert([
            'id' => self::PRODUCT_ID,
            'quantity' => self::INITIAL_STOCK,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function inspect(): array
    {
        $stock = DB::table(self::STOCKS)
            ->where('id', self::PRODUCT_ID)
            ->value('quantity');

        $orders = DB::table(self::ORDERS)
            ->where('product_id', self::PRODUCT_ID);

        return [
            'stock' => (int) $stock,
            'order_count' => $orders->count(),
            'ordered_quantity' => (int) $orders->sum(
                'quantity'
            ),
        ];
    }

    private function assertBusinessIntegrity(): void
    {
        $data = $this->inspect();

        $this->assertSame(
            self::INITIAL_STOCK,
            $data['stock'] + $data['ordered_quantity']
        );

        $this->assertGreaterThanOrEqual(
            0,
            $data['stock']
        );
    }

    private function installFailureTrigger(): void
    {
        DB::unprepared(
            "
            CREATE TRIGGER " . self::TRIGGER . "
            BEFORE UPDATE ON " . self::STOCKS . "
            FOR EACH ROW
            BEGIN
                SELECT RAISE(
                    ABORT,
                    'Simulated stock update failure'
                );
            END;
            "
        );
    }

    private function removeFailureTrigger(): void
    {
        DB::unprepared(
            'DROP TRIGGER IF EXISTS ' . self::TRIGGER
        );
    }

    private function assertStockUpdateFailed(
        callable $operation
    ): void {
        try {
            $operation();

            $this->fail(
                'Stock update should have failed.'
            );
        } catch (QueryException $e) {
            $this->assertStringContainsString(
                'Simulated stock update failure',
                $e->getMessage()
            );
        }
    }

    public function test_normal_order_results_are_identical(): void
    {
        $withoutResult = $this->without->place(
            1,
            self::PRODUCT_ID,
            5
        );

        $withoutDatabase = $this->inspect();

        $this->resetData();

        $withResult = $this->with->place(
            1,
            self::PRODUCT_ID,
            5
        );

        $withDatabase = $this->inspect();

        $this->assertSame(
            $withoutResult,
            $withResult
        );

        $this->assertSame(
            $withoutDatabase,
            $withDatabase
        );

        $this->assertSame(
            [
                'order_id' => 1,
                'product_id' => self::PRODUCT_ID,
                'ordered_quantity' => 5,
                'remaining_stock' => 15,
            ],
            $withResult
        );
    }

    public function test_normal_orders_preserve_business_integrity(): void
    {
        foreach ([
            $this->without,
            $this->with,
        ] as $service) {
            $this->resetData();

            $service->place(
                1,
                self::PRODUCT_ID,
                5
            );

            $this->assertSame(
                [
                    'stock' => 15,
                    'order_count' => 1,
                    'ordered_quantity' => 5,
                ],
                $this->inspect()
            );

            $this->assertBusinessIntegrity();
        }
    }

    public function test_insufficient_stock_is_rejected(): void
    {
        foreach ([
            $this->without,
            $this->with,
        ] as $service) {
            $this->resetData();

            $before = $this->inspect();

            try {
                $service->place(
                    1,
                    self::PRODUCT_ID,
                    21
                );

                $this->fail(
                    'Insufficient stock should be rejected.'
                );
            } catch (DomainException $e) {
                $this->assertSame(
                    'Insufficient stock.',
                    $e->getMessage()
                );
            }

            $this->assertSame(
                $before,
                $this->inspect()
            );

            $this->assertBusinessIntegrity();
        }
    }

    public function test_invalid_order_quantity_is_rejected(): void
    {
        foreach ([
            $this->without,
            $this->with,
        ] as $service) {
            foreach ([0, -1] as $quantity) {
                $this->resetData();

                $before = $this->inspect();

                try {
                    $service->place(
                        1,
                        self::PRODUCT_ID,
                        $quantity
                    );

                    $this->fail(
                        'Invalid quantity should be rejected.'
                    );
                } catch (InvalidArgumentException $e) {
                    $this->assertSame(
                        'Order quantity must be positive.',
                        $e->getMessage()
                    );
                }

                $this->assertSame(
                    $before,
                    $this->inspect()
                );
            }
        }
    }

    public function test_all_available_stock_can_be_sold(): void
    {
        foreach ([
            $this->without,
            $this->with,
        ] as $service) {
            $this->resetData();

            $service->place(
                1,
                self::PRODUCT_ID,
                20
            );

            $this->assertSame(
                [
                    'stock' => 0,
                    'order_count' => 1,
                    'ordered_quantity' => 20,
                ],
                $this->inspect()
            );

            $this->assertBusinessIntegrity();
        }
    }

    public function test_without_transaction_leaves_partial_update(): void
    {
        $this->installFailureTrigger();

        try {
            $this->assertStockUpdateFailed(
                fn () => $this->without->place(
                    1,
                    self::PRODUCT_ID,
                    5
                )
            );

            $data = $this->inspect();

            $this->assertSame(
                [
                    'stock' => 20,
                    'order_count' => 1,
                    'ordered_quantity' => 5,
                ],
                $data
            );

            $this->assertNotSame(
                self::INITIAL_STOCK,
                $data['stock'] + $data['ordered_quantity']
            );
        } finally {
            $this->removeFailureTrigger();
        }
    }

    public function test_transaction_rolls_back_partial_update(): void
    {
        $this->installFailureTrigger();

        try {
            $before = $this->inspect();

            $this->assertStockUpdateFailed(
                fn () => $this->with->place(
                    1,
                    self::PRODUCT_ID,
                    5
                )
            );

            $this->assertSame(
                $before,
                $this->inspect()
            );

            $this->assertSame(
                [
                    'stock' => 20,
                    'order_count' => 0,
                    'ordered_quantity' => 0,
                ],
                $this->inspect()
            );

            $this->assertBusinessIntegrity();
        } finally {
            $this->removeFailureTrigger();
        }
    }

    public function test_rollback_does_not_restore_php_object(): void
    {
        $stock = $this->stocks->find(
            self::PRODUCT_ID
        );

        $this->installFailureTrigger();

        try {
            $this->assertStockUpdateFailed(
                function () use ($stock) {
                    DB::transaction(
                        function () use ($stock) {
                            $stock->sell(5);

                            $this->orders->insert(
                                1,
                                self::PRODUCT_ID,
                                5
                            );

                            $this->stocks->save($stock);
                        }
                    );
                }
            );

            $this->assertSame(
                15,
                $stock->quantity()
            );

            $this->assertSame(
                20,
                $this->stocks
                    ->find(self::PRODUCT_ID)
                    ->quantity()
            );

            $this->assertSame(
                0,
                $this->inspect()['order_count']
            );

            $this->assertBusinessIntegrity();
        } finally {
            $this->removeFailureTrigger();
        }
    }

    public function test_saving_stale_object_after_rollback_breaks_integrity(): void
    {
        $stock = $this->stocks->find(
            self::PRODUCT_ID
        );

        $this->installFailureTrigger();

        try {
            $this->assertStockUpdateFailed(
                function () use ($stock) {
                    DB::transaction(
                        function () use ($stock) {
                            $stock->sell(5);

                            $this->orders->insert(
                                1,
                                self::PRODUCT_ID,
                                5
                            );

                            $this->stocks->save($stock);
                        }
                    );
                }
            );
        } finally {
            $this->removeFailureTrigger();
        }

        $this->assertSame(
            15,
            $stock->quantity()
        );

        $this->stocks->save($stock);

        $data = $this->inspect();

        $this->assertSame(
            [
                'stock' => 15,
                'order_count' => 0,
                'ordered_quantity' => 0,
            ],
            $data
        );

        $this->assertNotSame(
            self::INITIAL_STOCK,
            $data['stock'] + $data['ordered_quantity']
        );
    }

    public function test_entire_operation_can_be_retried_from_fresh_state(): void
    {
        $this->installFailureTrigger();

        try {
            $this->assertStockUpdateFailed(
                fn () => $this->with->place(
                    1,
                    self::PRODUCT_ID,
                    5
                )
            );
        } finally {
            $this->removeFailureTrigger();
        }

        $this->assertSame(
            [
                'stock' => 20,
                'order_count' => 0,
                'ordered_quantity' => 0,
            ],
            $this->inspect()
        );

        $result = $this->with->place(
            1,
            self::PRODUCT_ID,
            5
        );

        $this->assertSame(
            15,
            $result['remaining_stock']
        );

        $this->assertSame(
            [
                'stock' => 15,
                'order_count' => 1,
                'ordered_quantity' => 5,
            ],
            $this->inspect()
        );

        $this->assertBusinessIntegrity();
    }

    public function test_swallowed_exception_allows_partial_update(): void
    {
        $this->installFailureTrigger();

        try {
            $result = DB::transaction(function () {
                try {
                    return $this->processor->execute(
                        1,
                        self::PRODUCT_ID,
                        5
                    );
                } catch (QueryException $e) {
                    $this->assertStringContainsString(
                        'Simulated stock update failure',
                        $e->getMessage()
                    );

                    return false;
                }
            });

            $this->assertFalse($result);

            $data = $this->inspect();

            $this->assertSame(
                [
                    'stock' => 20,
                    'order_count' => 1,
                    'ordered_quantity' => 5,
                ],
                $data
            );

            $this->assertNotSame(
                self::INITIAL_STOCK,
                $data['stock'] + $data['ordered_quantity']
            );
        } finally {
            $this->removeFailureTrigger();
        }
    }

    public function test_rethrowing_exception_rolls_back_operation(): void
    {
        $this->installFailureTrigger();

        try {
            $this->assertStockUpdateFailed(
                function () {
                    DB::transaction(function () {
                        try {
                            return $this->processor->execute(
                                1,
                                self::PRODUCT_ID,
                                5
                            );
                        } catch (QueryException $e) {
                            throw $e;
                        }
                    });
                }
            );

            $this->assertSame(
                [
                    'stock' => 20,
                    'order_count' => 0,
                    'ordered_quantity' => 0,
                ],
                $this->inspect()
            );

            $this->assertBusinessIntegrity();
        } finally {
            $this->removeFailureTrigger();
        }
    }

    public function test_direct_processor_call_bypasses_transaction_boundary(): void
    {
        $this->installFailureTrigger();

        try {
            $this->assertStockUpdateFailed(
                fn () => $this->processor->execute(
                    1,
                    self::PRODUCT_ID,
                    5
                )
            );

            $data = $this->inspect();

            $this->assertSame(
                [
                    'stock' => 20,
                    'order_count' => 1,
                    'ordered_quantity' => 5,
                ],
                $data
            );

            $this->assertNotSame(
                self::INITIAL_STOCK,
                $data['stock'] + $data['ordered_quantity']
            );
        } finally {
            $this->removeFailureTrigger();
        }
    }

    public function test_successful_operation_restores_transaction_level(): void
    {
        $before = DB::transactionLevel();

        $this->with->place(
            1,
            self::PRODUCT_ID,
            5
        );

        $this->assertSame(
            $before,
            DB::transactionLevel()
        );

        $this->assertBusinessIntegrity();
    }

    public function test_failed_operation_restores_transaction_level(): void
    {
        $before = DB::transactionLevel();

        $this->installFailureTrigger();

        try {
            $this->assertStockUpdateFailed(
                fn () => $this->with->place(
                    1,
                    self::PRODUCT_ID,
                    5
                )
            );

            $this->assertSame(
                $before,
                DB::transactionLevel()
            );

            $this->assertBusinessIntegrity();
        } finally {
            $this->removeFailureTrigger();
        }
    }
}
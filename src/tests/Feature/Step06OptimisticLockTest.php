<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\SecureByDesign\Step06\OptimisticLock\Shared\ProductStock;

use App\SecureByDesign\Step06\OptimisticLock\Unprotected\StockRepository
    as UnprotectedRepository;

use App\SecureByDesign\Step06\OptimisticLock\Conditional\StockRepository
    as ConditionalRepository;

use App\SecureByDesign\Step06\OptimisticLock\Versioned\StockRepository
    as VersionedRepository;

use DomainException;
use InvalidArgumentException;
use RuntimeException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class Step06OptimisticLockTest extends TestCase
{
    use RefreshDatabase;

    private const TABLE = 'step06_versioned_stocks';

    private const PRODUCT_ID = 1001;

    private UnprotectedRepository $unprotected;

    private ConditionalRepository $conditional;

    private VersionedRepository $versioned;

    protected function setUp(): void
    {
        parent::setUp();

        $this->unprotected = new UnprotectedRepository();

        $this->conditional = new ConditionalRepository();

        $this->versioned = new VersionedRepository();

        $this->resetStock();
    }

    private function repositories(): array
    {
        return [
            $this->unprotected,
            $this->conditional,
            $this->versioned,
        ];
    }

    private function resetStock(): void
    {
        DB::table(self::TABLE)
            ->where('id', self::PRODUCT_ID)
            ->delete();

        $this->unprotected->insert(
            new ProductStock(
                productId: self::PRODUCT_ID,
                quantity: 20,
                version: 1
            )
        );
    }

    private function expectedStock(
        int $quantity,
        int $version,
        string $status = 'available'
    ): array {
        return [
            'product_id' => self::PRODUCT_ID,
            'quantity' => $quantity,
            'status' => $status,
            'version' => $version,
        ];
    }

    private function assertConflict(
        ProductStock $stock
    ): void {
        try {
            $this->versioned->save($stock);

            $this->fail(
                'Conflicting update should have been rejected.'
            );
        } catch (RuntimeException $e) {
            $this->assertSame(
                'Stock update condition was not satisfied.',
                $e->getMessage()
            );
        }
    }

    public function test_initial_stock_is_identical(): void
    {
        foreach ($this->repositories() as $repository) {
            $this->assertSame(
                $this->expectedStock(20, 1),
                $repository->find(
                    self::PRODUCT_ID
                )->toArray()
            );
        }
    }

    public function test_normal_sales_are_identical(): void
    {
        foreach ($this->repositories() as $repository) {
            $this->resetStock();

            $stock = $repository->find(
                self::PRODUCT_ID
            );

            $stock->sell(5);

            $saved = $repository->save($stock);

            $this->assertSame(
                $this->expectedStock(15, 2),
                $saved->toArray()
            );

            $this->assertSame(
                $saved->toArray(),
                $repository->find(
                    self::PRODUCT_ID
                )->toArray()
            );
        }
    }

    public function test_insufficient_stock_is_rejected(): void
    {
        foreach ($this->repositories() as $repository) {
            $this->resetStock();

            $stock = $repository->find(
                self::PRODUCT_ID
            );

            $before = $stock->toArray();

            try {
                $stock->sell(21);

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
                $stock->toArray()
            );

            $this->assertSame(
                $before,
                $repository->find(
                    self::PRODUCT_ID
                )->toArray()
            );
        }
    }

    public function test_invalid_sale_quantity_is_rejected(): void
    {
        foreach ($this->repositories() as $repository) {
            foreach ([0, -1] as $quantity) {
                $this->resetStock();

                $stock = $repository->find(
                    self::PRODUCT_ID
                );

                $before = $stock->toArray();

                try {
                    $stock->sell($quantity);

                    $this->fail(
                        'Invalid quantity should be rejected.'
                    );
                } catch (InvalidArgumentException $e) {
                    $this->assertNotEmpty(
                        $e->getMessage()
                    );
                }

                $this->assertSame(
                    $before,
                    $stock->toArray()
                );

                $this->assertSame(
                    $before,
                    $repository->find(
                        self::PRODUCT_ID
                    )->toArray()
                );
            }
        }
    }

    public function test_all_available_stock_can_be_sold(): void
    {
        $results = [];

        foreach ($this->repositories() as $repository) {
            $this->resetStock();

            $stock = $repository->find(
                self::PRODUCT_ID
            );

            $stock->sell(20);

            $saved = $repository->save($stock);

            $data = $saved->toArray();

            $this->assertSame(
                0,
                $data['quantity']
            );

            $this->assertSame(
                2,
                $data['version']
            );

            $this->assertNotSame(
                'available',
                $data['status']
            );

            $this->assertSame(
                $data,
                $repository->find(
                    self::PRODUCT_ID
                )->toArray()
            );

            $results[] = $data;
        }

        $this->assertSame(
            $results[0],
            $results[1]
        );

        $this->assertSame(
            $results[0],
            $results[2]
        );
    }

    public function test_unprotected_update_allows_lost_update(): void
    {
        $stockA = $this->unprotected->find(
            self::PRODUCT_ID
        );

        $stockB = $this->unprotected->find(
            self::PRODUCT_ID
        );

        $stockA->sell(5);
        $stockB->sell(3);

        $this->unprotected->save($stockA);

        $this->assertSame(
            $this->expectedStock(15, 2),
            $this->unprotected->find(
                self::PRODUCT_ID
            )->toArray()
        );

        $this->unprotected->save($stockB);

        $after = $this->unprotected->find(
            self::PRODUCT_ID
        )->toArray();

        $this->assertSame(
            $this->expectedStock(17, 3),
            $after
        );

        $this->assertNotSame(
            12,
            $after['quantity']
        );
    }

    public function test_status_condition_allows_lost_update(): void
    {
        $stockA = $this->conditional->find(
            self::PRODUCT_ID
        );

        $stockB = $this->conditional->find(
            self::PRODUCT_ID
        );

        $stockA->sell(5);
        $stockB->sell(3);

        $this->conditional->save($stockA);

        $before = $this->conditional->find(
            self::PRODUCT_ID
        )->toArray();

        $this->assertSame(
            $this->expectedStock(15, 2),
            $before
        );

        $this->conditional->save($stockB);

        $after = $this->conditional->find(
            self::PRODUCT_ID
        )->toArray();

        $this->assertSame(
            $this->expectedStock(17, 3),
            $after
        );

        $this->assertSame(
            $before['status'],
            $after['status']
        );

        $this->assertNotSame(
            12,
            $after['quantity']
        );
    }

    public function test_version_condition_rejects_lost_update(): void
    {
        $stockA = $this->versioned->find(
            self::PRODUCT_ID
        );

        $stockB = $this->versioned->find(
            self::PRODUCT_ID
        );

        $stockA->sell(5);
        $stockB->sell(3);

        $this->versioned->save($stockA);

        $this->assertConflict($stockB);

        $this->assertSame(
            $this->expectedStock(15, 2),
            $this->versioned->find(
                self::PRODUCT_ID
            )->toArray()
        );
    }

    public function test_failed_save_preserves_database_state(): void
    {
        $stockA = $this->versioned->find(
            self::PRODUCT_ID
        );

        $stockB = $this->versioned->find(
            self::PRODUCT_ID
        );

        $stockA->sell(5);

        $this->versioned->save($stockA);

        $before = $this->versioned->find(
            self::PRODUCT_ID
        )->toArray();

        $stockB->sell(3);

        $this->assertConflict($stockB);

        $after = $this->versioned->find(
            self::PRODUCT_ID
        )->toArray();

        $this->assertSame(
            $before,
            $after
        );

        $this->assertSame(
            $this->expectedStock(17, 1),
            $stockB->toArray()
        );

        $this->assertSame(
            $this->expectedStock(15, 2),
            $after
        );
    }

    public function test_sale_can_be_retried_from_fresh_state(): void
    {
        $stockA = $this->versioned->find(
            self::PRODUCT_ID
        );

        $stockB = $this->versioned->find(
            self::PRODUCT_ID
        );

        $stockA->sell(5);
        $stockB->sell(3);

        $this->versioned->save($stockA);

        $this->assertConflict($stockB);

        $freshStock = $this->versioned->find(
            self::PRODUCT_ID
        );

        $freshStock->sell(3);

        $saved = $this->versioned->save(
            $freshStock
        );

        $this->assertSame(
            $this->expectedStock(12, 3),
            $saved->toArray()
        );

        $this->assertSame(
            $saved->toArray(),
            $this->versioned->find(
                self::PRODUCT_ID
            )->toArray()
        );
    }

    public function test_retry_rejects_insufficient_stock(): void
    {
        $stockA = $this->versioned->find(
            self::PRODUCT_ID
        );

        $stockB = $this->versioned->find(
            self::PRODUCT_ID
        );

        $stockA->sell(15);
        $stockB->sell(10);

        $this->versioned->save($stockA);

        $this->assertConflict($stockB);

        $freshStock = $this->versioned->find(
            self::PRODUCT_ID
        );

        $before = $freshStock->toArray();

        try {
            $freshStock->sell(10);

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
            $freshStock->toArray()
        );

        $this->assertSame(
            $this->expectedStock(5, 2),
            $this->versioned->find(
                self::PRODUCT_ID
            )->toArray()
        );
    }

    public function test_direct_update_without_version_change_bypasses_lock(): void
    {
        $stock = $this->versioned->find(
            self::PRODUCT_ID
        );

        DB::table(self::TABLE)
            ->where('id', self::PRODUCT_ID)
            ->update([
                'quantity' => 15,
            ]);

        $this->assertSame(
            $this->expectedStock(20, 1),
            $stock->toArray()
        );

        $this->assertSame(
            $this->expectedStock(15, 1),
            $this->versioned->find(
                self::PRODUCT_ID
            )->toArray()
        );

        $stock->sell(3);

        $saved = $this->versioned->save($stock);

        $this->assertSame(
            $this->expectedStock(17, 2),
            $saved->toArray()
        );

        $this->assertSame(
            $saved->toArray(),
            $this->versioned->find(
                self::PRODUCT_ID
            )->toArray()
        );
    }

    public function test_direct_update_with_version_change_is_detected(): void
    {
        $stock = $this->versioned->find(
            self::PRODUCT_ID
        );

        DB::table(self::TABLE)
            ->where('id', self::PRODUCT_ID)
            ->update([
                'quantity' => 15,
                'version' => DB::raw('version + 1'),
            ]);

        $stock->sell(3);

        $this->assertConflict($stock);

        $this->assertSame(
            $this->expectedStock(15, 2),
            $this->versioned->find(
                self::PRODUCT_ID
            )->toArray()
        );
    }

    public function test_save_returns_entity_with_new_version(): void
    {
        $stock = $this->versioned->find(
            self::PRODUCT_ID
        );

        $stock->sell(5);

        $saved = $this->versioned->save($stock);

        $this->assertNotSame(
            $stock,
            $saved
        );

        $this->assertSame(
            $this->expectedStock(15, 1),
            $stock->toArray()
        );

        $this->assertSame(
            $this->expectedStock(15, 2),
            $saved->toArray()
        );

        $this->assertSame(
            $saved->toArray(),
            $this->versioned->find(
                self::PRODUCT_ID
            )->toArray()
        );
    }

    public function test_original_entity_cannot_be_saved_again(): void
    {
        $stock = $this->versioned->find(
            self::PRODUCT_ID
        );

        $stock->sell(5);

        $this->versioned->save($stock);

        $stock->sell(3);

        $this->assertConflict($stock);

        $this->assertSame(
            $this->expectedStock(12, 1),
            $stock->toArray()
        );

        $this->assertSame(
            $this->expectedStock(15, 2),
            $this->versioned->find(
                self::PRODUCT_ID
            )->toArray()
        );
    }

    public function test_previously_saved_entity_can_become_stale(): void
    {
        $stockA = $this->versioned->find(
            self::PRODUCT_ID
        );

        $stockA->sell(5);

        $savedA = $this->versioned->save(
            $stockA
        );

        $stockB = $this->versioned->find(
            self::PRODUCT_ID
        );

        $stockB->sell(3);

        $savedB = $this->versioned->save(
            $stockB
        );

        $this->assertSame(
            $this->expectedStock(15, 2),
            $savedA->toArray()
        );

        $this->assertSame(
            $this->expectedStock(12, 3),
            $savedB->toArray()
        );

        $savedA->sell(2);

        $this->assertConflict($savedA);

        $this->assertSame(
            $this->expectedStock(13, 2),
            $savedA->toArray()
        );

        $this->assertSame(
            $this->expectedStock(12, 3),
            $this->versioned->find(
                self::PRODUCT_ID
            )->toArray()
        );
    }
}
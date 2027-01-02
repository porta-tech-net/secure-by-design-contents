<?php

declare(strict_types=1);

namespace Tests\Feature;

use PDO;
use PDOException;
use RuntimeException;
use Tests\TestCase;

final class Step06DatabaseConcurrencyTest extends TestCase
{
    private ?string $database = null;

    private ?PDO $a = null;

    private ?PDO $b = null;

    protected function setUp(): void
    {
        parent::setUp();

        $path = tempnam(
            sys_get_temp_dir(),
            'step06_concurrency_'
        );

        if ($path === false) {
            throw new RuntimeException(
                'Temporary database creation failed.'
            );
        }

        $this->database = $path;

        $this->a = $this->connect();

        $this->a->exec(
            'PRAGMA journal_mode = DELETE'
        );

        $this->a->exec(
            "
            CREATE TABLE orders (
                id INTEGER PRIMARY KEY,
                status TEXT NOT NULL,
                payment_id TEXT NULL,
                cancellation_reason TEXT NULL
            )
            "
        );

        $this->a->exec(
            "
            CREATE TABLE stocks (
                id INTEGER PRIMARY KEY,
                quantity INTEGER NOT NULL,
                status TEXT NOT NULL,
                version INTEGER NOT NULL
            )
            "
        );

        $this->a->exec(
            "
            INSERT INTO orders (id, status)
            VALUES
                (1, 'pending'),
                (2, 'pending')
            "
        );

        $this->a->exec(
            "
            INSERT INTO stocks
                (id, quantity, status, version)
            VALUES
                (1001, 20, 'available', 1)
            "
        );

        $this->b = $this->connect();
    }

    private function connect(): PDO
    {
        $pdo = new PDO(
            'sqlite:' . $this->database
        );

        $pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $pdo->setAttribute(
            PDO::ATTR_DEFAULT_FETCH_MODE,
            PDO::FETCH_ASSOC
        );

        $pdo->exec(
            'PRAGMA busy_timeout = 100'
        );

        $pdo->exec(
            'PRAGMA read_uncommitted = 0'
        );

        return $pdo;
    }

    protected function tearDown(): void
    {
        try {
            foreach ([$this->a, $this->b] as $pdo) {
                if ($pdo === null) {
                    continue;
                }

                try {
                    $pdo->exec('ROLLBACK');
                } catch (PDOException) {
                    // トランザクションが存在しない場合
                }
            }

            unset($pdo);

            $this->a = null;
            $this->b = null;

            if ($this->database !== null) {
                foreach ([
                    '',
                    '-journal',
                    '-wal',
                    '-shm',
                ] as $suffix) {
                    $file = $this->database . $suffix;

                    if (is_file($file)) {
                        unlink($file);
                    }
                }
            }
        } finally {
            parent::tearDown();
        }
    }

    private function order(
        PDO $pdo,
        int $id = 1
    ): array {
        $statement = $pdo->prepare(
            'SELECT * FROM orders WHERE id = ?'
        );

        $statement->execute([$id]);

        $result = $statement->fetch();

        $statement->closeCursor();

        if ($result === false) {
            throw new RuntimeException(
                'Order not found.'
            );
        }

        return $result;
    }

    private function stock(PDO $pdo): array
    {
        $statement = $pdo->query(
            'SELECT * FROM stocks WHERE id = 1001'
        );

        $result = $statement->fetch();

        $statement->closeCursor();

        if ($result === false) {
            throw new RuntimeException(
                'Stock not found.'
            );
        }

        return $result;
    }

    private function pay(
        PDO $pdo,
        int $id = 1,
        bool $conditional = false
    ): int {
        $sql = "
            UPDATE orders
            SET status = 'paid',
                payment_id = 'PAY-001',
                cancellation_reason = NULL
            WHERE id = ?
        ";

        if ($conditional) {
            $sql .= " AND status = 'pending'";
        }

        $statement = $pdo->prepare($sql);

        $statement->execute([$id]);

        return $statement->rowCount();
    }

    private function cancel(
        PDO $pdo,
        int $id = 1,
        bool $conditional = false
    ): int {
        $sql = "
            UPDATE orders
            SET status = 'cancelled',
                payment_id = NULL,
                cancellation_reason = 'Customer request'
            WHERE id = ?
        ";

        if ($conditional) {
            $sql .= " AND status = 'pending'";
        }

        $statement = $pdo->prepare($sql);

        $statement->execute([$id]);

        return $statement->rowCount();
    }

    private function assertDatabaseLocked(
        callable $operation
    ): void {
        try {
            $operation();

            $this->fail(
                'Database lock should have been detected.'
            );
        } catch (PDOException $e) {
            $code = (int) ($e->errorInfo[1] ?? 0);

            $this->assertContains(
                $code & 0xff,
                [5, 6]
            );
        }
    }

    private function enableWal(): void
    {
        $this->b = null;

        $statement = $this->a->query(
            'PRAGMA journal_mode = WAL'
        );

        $mode = $statement->fetchColumn();

        $statement->closeCursor();

        $this->assertSame(
            'wal',
            strtolower((string) $mode)
        );

        $this->b = $this->connect();
    }

    private function pendingOrderIds(
        PDO $pdo
    ): array {
        $statement = $pdo->query(
            "
            SELECT id
            FROM orders
            WHERE status = 'pending'
            ORDER BY id
            "
        );

        $ids = $statement->fetchAll(
            PDO::FETCH_COLUMN
        );

        $statement->closeCursor();

        return array_map('intval', $ids);
    }

    private function updateStock(
        PDO $pdo,
        int $quantity,
        ?string $expectedStatus = null,
        ?int $expectedVersion = null
    ): int {
        $sql = "
            UPDATE stocks
            SET quantity = ?,
                status = ?,
                version = version + 1
            WHERE id = 1001
        ";

        $bindings = [
            $quantity,
            $quantity > 0
                ? 'available'
                : 'sold_out',
        ];

        if ($expectedStatus !== null) {
            $sql .= ' AND status = ?';

            $bindings[] = $expectedStatus;
        }

        if ($expectedVersion !== null) {
            $sql .= ' AND version = ?';

            $bindings[] = $expectedVersion;
        }

        $statement = $pdo->prepare($sql);

        $statement->execute($bindings);

        return $statement->rowCount();
    }

    public function test_independent_connections_share_database(): void
    {
        $this->assertNotSame(
            $this->a,
            $this->b
        );

        $this->assertSame(
            $this->order($this->a),
            $this->order($this->b)
        );

        $this->assertSame(
            $this->stock($this->a),
            $this->stock($this->b)
        );
    }

    public function test_uncommitted_update_is_not_visible(): void
    {
        $this->a->exec('BEGIN');

        $this->pay($this->a);

        $this->assertSame(
            'paid',
            $this->order($this->a)['status']
        );

        $this->assertSame(
            'pending',
            $this->order($this->b)['status']
        );

        $this->a->exec('COMMIT');

        $this->assertSame(
            'paid',
            $this->order($this->b)['status']
        );
    }

    public function test_read_uncommitted_does_not_expose_dirty_data(): void
    {
        $this->b->exec(
            'PRAGMA read_uncommitted = 1'
        );

        $this->a->exec('BEGIN');

        $this->pay($this->a);

        $this->assertSame(
            'paid',
            $this->order($this->a)['status']
        );

        $this->assertSame(
            'pending',
            $this->order($this->b)['status']
        );

        $this->a->exec('ROLLBACK');

        $this->assertSame(
            'pending',
            $this->order($this->b)['status']
        );
    }

    public function test_rollback_preserves_original_state(): void
    {
        $before = $this->order($this->b);

        $this->a->exec('BEGIN');

        $this->pay($this->a);

        $this->a->exec('ROLLBACK');

        $this->assertSame(
            $before,
            $this->order($this->a)
        );

        $this->assertSame(
            $before,
            $this->order($this->b)
        );
    }

    public function test_unprotected_update_allows_lost_update(): void
    {
        $orderA = $this->order($this->a);
        $orderB = $this->order($this->b);

        $this->assertSame(
            'pending',
            $orderA['status']
        );

        $this->assertSame(
            'pending',
            $orderB['status']
        );

        $this->assertSame(
            1,
            $this->pay($this->a)
        );

        $this->assertSame(
            'paid',
            $this->order($this->b)['status']
        );

        $this->assertSame(
            1,
            $this->cancel($this->b)
        );

        $this->assertSame(
            'cancelled',
            $this->order($this->a)['status']
        );
    }

    public function test_status_condition_rejects_conflicting_transition(): void
    {
        $orderA = $this->order($this->a);
        $orderB = $this->order($this->b);

        $this->assertSame(
            $orderA,
            $orderB
        );

        $this->assertSame(
            1,
            $this->pay(
                $this->a,
                conditional: true
            )
        );

        $before = $this->order($this->a);

        $this->assertSame(
            0,
            $this->cancel(
                $this->b,
                conditional: true
            )
        );

        $this->assertSame(
            $before,
            $this->order($this->b)
        );

        $this->assertSame(
            'paid',
            $before['status']
        );
    }

    public function test_delete_mode_reader_blocks_write_completion(): void
    {
        $this->a->exec('BEGIN');

        $before = $this->order($this->a);

        $this->assertDatabaseLocked(
            fn () => $this->pay($this->b)
        );

        $this->assertSame(
            $before,
            $this->order($this->a)
        );

        $this->a->exec('COMMIT');

        $this->assertSame(
            1,
            $this->pay($this->b)
        );

        $this->assertSame(
            'paid',
            $this->order($this->a)['status']
        );
    }

    public function test_wal_preserves_read_snapshot(): void
    {
        $this->enableWal();

        $this->a->exec('BEGIN');

        $before = $this->order($this->a);

        $this->assertSame(
            1,
            $this->pay($this->b)
        );

        $this->assertSame(
            'paid',
            $this->order($this->b)['status']
        );

        $this->assertSame(
            $before,
            $this->order($this->a)
        );

        $this->a->exec('COMMIT');

        $this->assertSame(
            'paid',
            $this->order($this->a)['status']
        );
    }

    public function test_wal_preserves_query_result_range(): void
    {
        $this->enableWal();

        $this->a->exec('BEGIN');

        $this->assertSame(
            [1, 2],
            $this->pendingOrderIds($this->a)
        );

        $this->b->exec(
            "
            INSERT INTO orders (id, status)
            VALUES (3, 'pending')
            "
        );

        $this->assertSame(
            [1, 2, 3],
            $this->pendingOrderIds($this->b)
        );

        $this->assertSame(
            [1, 2],
            $this->pendingOrderIds($this->a)
        );

        $this->a->exec('COMMIT');

        $this->assertSame(
            [1, 2, 3],
            $this->pendingOrderIds($this->a)
        );
    }

    public function test_wal_rejects_write_from_stale_snapshot(): void
    {
        $this->enableWal();

        $this->a->exec('BEGIN');

        $this->assertSame(
            'pending',
            $this->order($this->a)['status']
        );

        $this->pay($this->b);

        $this->assertDatabaseLocked(
            fn () => $this->cancel($this->a)
        );

        $this->a->exec('ROLLBACK');

        $this->assertSame(
            'paid',
            $this->order($this->a)['status']
        );
    }

    public function test_begin_immediate_blocks_another_writer(): void
    {
        $this->a->exec('BEGIN IMMEDIATE');

        $this->assertSame(
            'pending',
            $this->order($this->b)['status']
        );

        $this->assertDatabaseLocked(
            fn () => $this->b->exec(
                'BEGIN IMMEDIATE'
            )
        );

        $this->pay($this->a);

        $this->a->exec('COMMIT');

        $this->b->exec('BEGIN IMMEDIATE');

        $this->assertSame(
            'paid',
            $this->order($this->b)['status']
        );

        $this->assertSame(
            0,
            $this->cancel(
                $this->b,
                conditional: true
            )
        );

        $this->b->exec('COMMIT');
    }

    public function test_write_lock_also_blocks_other_records(): void
    {
        $this->a->exec('BEGIN IMMEDIATE');

        $this->order($this->a, 1);

        $this->assertDatabaseLocked(
            fn () => $this->pay($this->b, 2)
        );

        $this->a->exec('ROLLBACK');

        $this->assertSame(
            1,
            $this->pay($this->b, 2)
        );

        $this->assertSame(
            'pending',
            $this->order($this->a, 1)['status']
        );

        $this->assertSame(
            'paid',
            $this->order($this->a, 2)['status']
        );
    }

    public function test_lock_does_not_protect_previously_loaded_data(): void
    {
        $oldOrder = $this->order($this->b);

        $this->assertSame(
            'pending',
            $oldOrder['status']
        );

        $this->a->exec('BEGIN IMMEDIATE');

        $this->pay($this->a);

        $this->a->exec('COMMIT');

        $this->b->exec('BEGIN IMMEDIATE');

        // 古い取得結果を基に業務判断する
        if ($oldOrder['status'] === 'pending') {
            $this->assertSame(
                1,
                $this->cancel($this->b)
            );
        }

        $this->b->exec('COMMIT');

        $this->assertSame(
            'cancelled',
            $this->order($this->a)['status']
        );
    }

    public function test_stock_status_condition_allows_lost_update(): void
    {
        $stockA = $this->stock($this->a);
        $stockB = $this->stock($this->b);

        $this->assertSame(
            1,
            $this->updateStock(
                $this->a,
                (int) $stockA['quantity'] - 5,
                expectedStatus: $stockA['status']
            )
        );

        $this->assertSame(
            1,
            $this->updateStock(
                $this->b,
                (int) $stockB['quantity'] - 3,
                expectedStatus: $stockB['status']
            )
        );

        $after = $this->stock($this->a);

        $this->assertSame(
            17,
            (int) $after['quantity']
        );

        $this->assertSame(
            3,
            (int) $after['version']
        );

        $this->assertSame(
            'available',
            $after['status']
        );
    }

    public function test_version_condition_rejects_conflicting_update(): void
    {
        $stockA = $this->stock($this->a);
        $stockB = $this->stock($this->b);

        $this->assertSame(
            1,
            $this->updateStock(
                $this->a,
                (int) $stockA['quantity'] - 5,
                expectedVersion: (int) $stockA['version']
            )
        );

        $before = $this->stock($this->a);

        $this->assertSame(
            0,
            $this->updateStock(
                $this->b,
                (int) $stockB['quantity'] - 3,
                expectedVersion: (int) $stockB['version']
            )
        );

        $this->assertSame(
            $before,
            $this->stock($this->b)
        );

        $this->assertSame(
            15,
            (int) $before['quantity']
        );

        $this->assertSame(
            2,
            (int) $before['version']
        );
    }

    public function test_retry_from_fresh_stock_preserves_both_sales(): void
    {
        $stockA = $this->stock($this->a);
        $stockB = $this->stock($this->b);

        $this->assertSame(
            1,
            $this->updateStock(
                $this->a,
                (int) $stockA['quantity'] - 5,
                expectedVersion: (int) $stockA['version']
            )
        );

        $this->assertSame(
            0,
            $this->updateStock(
                $this->b,
                (int) $stockB['quantity'] - 3,
                expectedVersion: (int) $stockB['version']
            )
        );

        $fresh = $this->stock($this->b);

        $this->assertGreaterThanOrEqual(
            3,
            (int) $fresh['quantity']
        );

        $this->assertSame(
            1,
            $this->updateStock(
                $this->b,
                (int) $fresh['quantity'] - 3,
                expectedVersion: (int) $fresh['version']
            )
        );

        $after = $this->stock($this->a);

        $this->assertSame(
            12,
            (int) $after['quantity']
        );

        $this->assertSame(
            3,
            (int) $after['version']
        );

        $this->assertSame(
            'available',
            $after['status']
        );
    }
}
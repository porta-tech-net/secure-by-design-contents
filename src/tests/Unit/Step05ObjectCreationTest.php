<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use InvalidArgumentException;
use ArgumentCountError;
use Error;

use App\SecureByDesign\Step05\StateIntegrity\Shared\SaleDate;
use App\SecureByDesign\Step05\StateIntegrity\Consistent\SalePeriod;

use App\SecureByDesign\Step05\ObjectCreation\Incomplete\ProductSale as IncompleteSale;
use App\SecureByDesign\Step05\ObjectCreation\Complete\ProductSale as CompleteSale;

final class Step05ObjectCreationTest extends TestCase
{
    private function period(): SalePeriod
    {
        return new SalePeriod(
            new SaleDate('2027-01-10'),
            new SaleDate('2027-01-20')
        );
    }

    public function test_incomplete_entity_can_exist(): void
    {
        $sale = new IncompleteSale();

        $this->assertSame([
            'sale_id' => null,
            'product_id' => null,
            'sale_period' => null,
        ], $sale->details());
    }

    public function test_incomplete_entity_remains_after_failure(): void
    {
        $sale = new IncompleteSale();

        $sale->setSaleId(1);

        try {
            $sale->setProductId(-1);
            $this->fail('Exception was not thrown');
        } catch (InvalidArgumentException $e) {
            $this->assertSame([
                'sale_id' => 1,
                'product_id' => null,
                'sale_period' => null,
            ], $sale->details());
        }
    }

    public function test_complete_entity_requires_all_arguments(): void
    {
        $this->expectException(
            ArgumentCountError::class
        );

        new CompleteSale();
    }

    public function test_complete_entity_rejects_invalid_id(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new CompleteSale(
            -1,
            1001,
            $this->period()
        );
    }

    public function test_complete_entity_rejects_invalid_product_id(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new CompleteSale(
            1,
            -1,
            $this->period()
        );
    }

    public function test_valid_creation_has_same_result(): void
    {
        $incomplete = new IncompleteSale();

        $incomplete->setSaleId(1);
        $incomplete->setProductId(1001);
        $incomplete->setSalePeriod($this->period());

        $complete = new CompleteSale(
            1,
            1001,
            $this->period()
        );

        $this->assertSame(
            $incomplete->details(),
            $complete->details()
        );
    }

    public function test_incomplete_entity_allows_id_change(): void
    {
        $sale = new IncompleteSale();

        $sale->setSaleId(1);
        $sale->setSaleId(999);

        $this->assertSame(
            999,
            $sale->details()['sale_id']
        );
    }

    public function test_complete_entity_has_no_id_setter(): void
    {
        $sale = new CompleteSale(
            1,
            1001,
            $this->period()
        );

        $this->assertFalse(
            method_exists($sale, 'setSaleId')
        );
    }

    public function test_constructor_cannot_reinitialize_entity(): void
    {
        $sale = new CompleteSale(
            1,
            1001,
            $this->period()
        );

        $before = $sale->details();

        try {
            $sale->__construct(
                999,
                1002,
                $this->period()
            );

            $this->fail('Error was not thrown');
        } catch (Error $e) {
            $this->assertSame(
                $before,
                $sale->details()
            );
        }
    }
}
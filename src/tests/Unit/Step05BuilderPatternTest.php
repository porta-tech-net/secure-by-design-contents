<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use InvalidArgumentException;
use LogicException;

use App\SecureByDesign\Step05\StateIntegrity\Shared\SaleDate;
use App\SecureByDesign\Step05\StateIntegrity\Consistent\SalePeriod;

use App\SecureByDesign\Step05\BuilderPattern\ProductSaleBuilder;
use App\SecureByDesign\Step05\FluentInterface\Constructor\ProductSale;

final class Step05BuilderPatternTest extends TestCase
{
    private function period(): SalePeriod
    {
        return new SalePeriod(
            new SaleDate('2027-01-10'),
            new SaleDate('2027-01-20')
        );
    }

    private function builder(): ProductSaleBuilder
    {
        return (new ProductSaleBuilder())
            ->withSaleId(1)
            ->withProductId(1001)
            ->withSalePeriod($this->period());
    }

    public function test_builder_and_constructor_have_same_result(): void
    {
        $built = $this->builder()
            ->withCampaignCode('NEWYEAR')
            ->build();

        $direct = new ProductSale(
            saleId: 1,
            productId: 1001,
            salePeriod: $this->period(),
            campaignCode: 'NEWYEAR'
        );

        $this->assertSame(
            $direct->details(),
            $built->details()
        );
    }

    public function test_incomplete_builder_is_not_entity(): void
    {
        $builder = new ProductSaleBuilder();

        $this->assertNotInstanceOf(
            ProductSale::class,
            $builder
        );
    }

    public function test_incomplete_builder_cannot_build(): void
    {
        $this->expectException(
            LogicException::class
        );

        (new ProductSaleBuilder())
            ->withSaleId(1)
            ->build();
    }

    public function test_invalid_product_id_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->builder()
            ->withProductId(-1)
            ->build();
    }

    public function test_builder_change_does_not_modify_completed_entity(): void
    {
        $builder = $this->builder()
            ->withDiscountRate(10);

        $first = $builder->build();

        $second = $builder
            ->withDiscountRate(30)
            ->build();

        $this->assertSame(
            10,
            $first->details()['discount_rate']
        );

        $this->assertSame(
            30,
            $second->details()['discount_rate']
        );
    }

    public function test_completed_entity_has_no_discount_modifier(): void
    {
        $sale = $this->builder()->build();

        $this->assertFalse(
            method_exists($sale, 'withDiscountRate')
        );
    }
}
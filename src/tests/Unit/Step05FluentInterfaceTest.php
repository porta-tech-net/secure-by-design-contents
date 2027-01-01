<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

use App\SecureByDesign\Step05\StateIntegrity\Shared\SaleDate;
use App\SecureByDesign\Step05\StateIntegrity\Consistent\SalePeriod;

use App\SecureByDesign\Step05\FluentInterface\Constructor\ProductSale as ConstructorSale;
use App\SecureByDesign\Step05\FluentInterface\Mutable\ProductSale as MutableSale;
use App\SecureByDesign\Step05\FluentInterface\Immutable\ProductSale as ImmutableSale;

final class Step05FluentInterfaceTest extends TestCase
{
    private function period(): SalePeriod
    {
        return new SalePeriod(
            new SaleDate('2027-01-10'),
            new SaleDate('2027-01-20')
        );
    }

    public function test_all_creation_methods_have_same_result(): void
    {
        $period = $this->period();

        $positional = new ConstructorSale(
            1, 1001, $period, null, null, 'NEWYEAR'
        );

        $named = new ConstructorSale(
            saleId: 1,
            productId: 1001,
            salePeriod: $period,
            campaignCode: 'NEWYEAR'
        );

        $mutable = (new MutableSale(
            1, 1001, $period
        ))->withCampaignCode('NEWYEAR');

        $immutable = (new ImmutableSale(
            1, 1001, $period
        ))->withCampaignCode('NEWYEAR');

        $this->assertSame(
            $positional->details(),
            $named->details()
        );

        $this->assertSame(
            $positional->details(),
            $mutable->details()
        );

        $this->assertSame(
            $positional->details(),
            $immutable->details()
        );
    }

    public function test_mutable_fluent_changes_original(): void
    {
        $original = new MutableSale(
            1, 1001, $this->period()
        );

        $updated = $original->withDiscountRate(20);

        $this->assertSame($original, $updated);

        $this->assertSame(
            20,
            $original->details()['discount_rate']
        );
    }

    public function test_immutable_fluent_preserves_original(): void
    {
        $original = new ImmutableSale(
            1, 1001, $this->period()
        );

        $updated = $original->withDiscountRate(20);

        $this->assertNotSame($original, $updated);

        $this->assertNull(
            $original->details()['discount_rate']
        );

        $this->assertSame(
            20,
            $updated->details()['discount_rate']
        );
    }

    public function test_mutable_chain_retains_previous_change(): void
    {
        $sale = new MutableSale(
            1, 1001, $this->period()
        );

        try {
            $sale->withDiscountRate(20)
                ->withPurchaseLimit(999);

            $this->fail('Exception was not thrown');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(
                20,
                $sale->details()['discount_rate']
            );

            $this->assertNull(
                $sale->details()['purchase_limit']
            );
        }
    }

    public function test_immutable_chain_preserves_original_on_failure(): void
    {
        $sale = new ImmutableSale(
            1, 1001, $this->period()
        );

        $before = $sale->details();

        try {
            $sale->withDiscountRate(20)
                ->withPurchaseLimit(999);

            $this->fail('Exception was not thrown');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(
                $before,
                $sale->details()
            );
        }
    }
}
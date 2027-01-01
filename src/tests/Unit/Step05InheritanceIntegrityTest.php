<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use InvalidArgumentException;
use ReflectionClass;

use App\SecureByDesign\Step05\StateIntegrity\Shared\SaleDate;
use App\SecureByDesign\Step05\StateIntegrity\Consistent\SalePeriod;

use App\SecureByDesign\Step05\InheritanceIntegrity\Extensible\ProductSale as ExtensibleSale;
use App\SecureByDesign\Step05\InheritanceIntegrity\Extensible\SpecialProductSale;
use App\SecureByDesign\Step05\InheritanceIntegrity\Restricted\ProductSale as RestrictedSale;

final class Step05InheritanceIntegrityTest extends TestCase
{
    private function period(): SalePeriod
    {
        return new SalePeriod(
            new SaleDate('2027-01-10'),
            new SaleDate('2027-01-20')
        );
    }

    public function test_normal_discount_has_same_result(): void
    {
        $extensible = new ExtensibleSale(
            1, 1001, $this->period(), 50
        );

        $restricted = new RestrictedSale(
            1, 1001, $this->period(), 50
        );

        $this->assertSame(
            $extensible->details(),
            $restricted->details()
        );
    }

    public function test_base_class_rejects_excessive_discount(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new ExtensibleSale(
            1, 1001, $this->period(), 80
        );
    }

    public function test_subclass_can_override_business_constraint(): void
    {
        $sale = new SpecialProductSale(
            1, 1001, $this->period(), 80
        );

        $this->assertInstanceOf(
            ExtensibleSale::class,
            $sale
        );

        $this->assertSame(
            80,
            $sale->details()['discount_rate']
        );
    }

    public function test_restricted_class_rejects_excessive_discount(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new RestrictedSale(
            1, 1001, $this->period(), 80
        );
    }

    public function test_restricted_class_is_final(): void
    {
        $this->assertFalse(
            (new ReflectionClass(
                ExtensibleSale::class
            ))->isFinal()
        );

        $this->assertTrue(
            (new ReflectionClass(
                RestrictedSale::class
            ))->isFinal()
        );
    }
}
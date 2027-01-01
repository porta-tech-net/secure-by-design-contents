<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

use App\SecureByDesign\Step05\StateIntegrity\Shared\SaleDate;
use App\SecureByDesign\Step05\StateIntegrity\Individual\SalePeriod as IndividualPeriod;
use App\SecureByDesign\Step05\StateIntegrity\Consistent\SalePeriod as ConsistentPeriod;

final class Step05StateIntegrityTest extends TestCase
{
    public function test_invalid_date_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new SaleDate('2027-02-30');
    }

    public function test_valid_period_has_same_result(): void
    {
        $start = new SaleDate('2027-01-10');
        $end = new SaleDate('2027-01-20');

        $individual = new IndividualPeriod($start, $end);
        $consistent = new ConsistentPeriod($start, $end);

        $this->assertSame(
            $individual->details(),
            $consistent->details()
        );
    }

    public function test_individual_validation_allows_invalid_period(): void
    {
        $period = new IndividualPeriod(
            new SaleDate('2027-01-20'),
            new SaleDate('2027-01-10')
        );

        $this->assertSame([
            'start_date' => '2027-01-20',
            'end_date' => '2027-01-10',
        ], $period->details());
    }

    public function test_consistent_validation_rejects_invalid_period(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new ConsistentPeriod(
            new SaleDate('2027-01-20'),
            new SaleDate('2027-01-10')
        );
    }

    public function test_same_day_period_is_allowed(): void
    {
        $period = new ConsistentPeriod(
            new SaleDate('2027-01-10'),
            new SaleDate('2027-01-10')
        );

        $this->assertSame([
            'start_date' => '2027-01-10',
            'end_date' => '2027-01-10',
        ], $period->details());
    }
}
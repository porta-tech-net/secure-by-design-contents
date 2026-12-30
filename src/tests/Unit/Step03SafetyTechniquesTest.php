<?php

declare(strict_types=1);

namespace Tests\Unit;

use DateTimeImmutable;
use InvalidArgumentException;
use Error;
use PHPUnit\Framework\TestCase;

use App\SecureByDesign\Step03\Immutability\Mutable\CreditAssessment
    as MutableAssessment;
use App\SecureByDesign\Step03\Immutability\Mutable\CreditDecisionService
    as MutableDecision;

use App\SecureByDesign\Step03\Immutability\Immutable\CreditAssessment
    as ImmutableAssessment;
use App\SecureByDesign\Step03\Immutability\Immutable\CreditDecisionService
    as ImmutableDecision;

use App\SecureByDesign\Step03\FailFast\LateFailure\OrderService
    as LateFailure;
use App\SecureByDesign\Step03\FailFast\EarlyFailure\OrderService
    as EarlyFailure;

use App\SecureByDesign\Step03\Validation\ControllerOnly\OrderService
    as ControllerOnly;
use App\SecureByDesign\Step03\Validation\BusinessValidation\OrderService
    as BusinessValidation;

final class Step03SafetyTechniquesTest extends TestCase
{
    public function test_mutable_assessment(): void
    {
        $now = new DateTimeImmutable();

        $assessment = new MutableAssessment(
            5, 60, $now, $now->modify('+30 days')
        );

        $service = new MutableDecision();

        $this->assertFalse(
            $service->allowsDeferredPayment($assessment, $now)
        );

        $sharedAssessment = $assessment;
        $sharedAssessment->creditRating = 100;

        $this->assertSame(100, $assessment->creditRating);

        $this->assertTrue(
            $service->allowsDeferredPayment($assessment, $now)
        );
    }

    public function test_immutable_assessment(): void
    {
        $now = new DateTimeImmutable();

        $assessment = new ImmutableAssessment(
            5, 60, $now, $now->modify('+30 days')
        );

        $service = new ImmutableDecision();

        $this->assertFalse(
            $service->allowsDeferredPayment($assessment, $now)
        );

        try {
            $sharedAssessment = $assessment;
            $sharedAssessment->creditRating = 100;

            $this->fail('Expected readonly modification error');
        } catch (Error $e) {
            $this->assertStringContainsString(
                'Cannot modify readonly property',
                $e->getMessage()
            );
        }

        $this->assertSame(60, $assessment->creditRating);

        $this->assertFalse(
            $service->allowsDeferredPayment($assessment, $now)
        );
    }

    public function test_late_failure(): void
    {
        $service = new LateFailure();

        try {
            $service->place(11);

            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(
                'Order quantity must be between 1 and 10',
                $e->getMessage()
            );
        }

        $this->assertSame(9, $service->getAvailableStock());
    }

    public function test_early_failure(): void
    {
        $service = new EarlyFailure();

        try {
            $service->place(11);

            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(
                'Order quantity must be between 1 and 10',
                $e->getMessage()
            );
        }

        $this->assertSame(20, $service->getAvailableStock());
    }

    public function test_controller_only_validation(): void
    {
        $cases = [
            [11, 9],
            [-5, 25],
            [0, 20],
        ];

        foreach ($cases as [$quantity, $expectedStock]) {
            $service = new ControllerOnly();

            $this->assertTrue($service->place($quantity));

            $this->assertSame(
                $expectedStock,
                $service->getAvailableStock()
            );
        }
    }

    public function test_business_validation(): void
    {
        foreach ([11, -5, 0] as $quantity) {
            $service = new BusinessValidation();

            try {
                $service->place($quantity);

                $this->fail('Expected InvalidArgumentException');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(
                    'Order quantity must be between 1 and 10',
                    $e->getMessage()
                );
            }

            $this->assertSame(
                20,
                $service->getAvailableStock()
            );
        }
    }
}
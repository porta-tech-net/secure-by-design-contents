<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class Step03BusinessValidationTest extends TestCase
{
    public function test_valid_quantity(): void
    {
        $this->postJson(
            '/step03/validation/business-validation/orders',
            ['quantity' => 3]
        )
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('available_stock', 17);
    }

    public function test_invalid_quantity(): void
    {
        foreach ([0, -5, 11, 1.5, 'abc'] as $quantity) {
            $this->postJson(
                '/step03/validation/business-validation/orders',
                ['quantity' => $quantity]
            )
                ->assertStatus(422)
                ->assertJsonValidationErrors('quantity');
        }
    }
}
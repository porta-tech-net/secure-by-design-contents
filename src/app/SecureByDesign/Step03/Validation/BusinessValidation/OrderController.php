<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step03\Validation\BusinessValidation;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class OrderController
{
    public function __invoke(
        Request $request,
        OrderService $service
    ): JsonResponse {
        $validated = $request->validate([
            'quantity' => [
                'required',
                'integer',
            ],
        ]);

        try {
            $result = $service->place(
                (int) $validated['quantity']
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => [
                    'quantity' => [$e->getMessage()],
                ],
            ], 422);
        }

        return response()->json([
            'success' => $result,
            'available_stock' => $service->getAvailableStock(),
        ]);
    }
}
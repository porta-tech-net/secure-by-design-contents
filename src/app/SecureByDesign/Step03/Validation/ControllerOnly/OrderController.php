<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step03\Validation\ControllerOnly;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
                'between:1,10',
            ],
        ]);

        $result = $service->place(
            (int) $validated['quantity']
        );

        return response()->json([
            'success' => $result,
            'available_stock' => $service->getAvailableStock(),
        ]);
    }
}
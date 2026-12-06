<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step02\BoundedContext\Ordering;

use App\SecureByDesign\Step02\BoundedContext\CreditManagement\CreditManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController
{
    public function store(
        Request $request,
        string $orderType
    ): JsonResponse {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:prepaid,deferred'],
        ]);

        $customerId = (int) $request->user()->id;

        $permission = new CreditManagementService();

        $service = match ($orderType) {
            'normal' => new NormalOrderService($permission),
            'reservation' => new ReservationOrderService($permission),
            'subscription' => new SubscriptionOrderService($permission),
            'reorder' => new ReorderService($permission),
            default => abort(404),
        };

        $order = $service->place(
            $customerId,
            $validated['product_name'],
            (int) $validated['quantity'],
            $validated['payment_method']
        );

        if ($order === null) {
            return response()->json([
                'success' => false,
                'message' => 'Deferred payment is not allowed',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'order' => [
                'id' => $order->id,
                'customer_id' => $order->customer_id,
                'product_name' => $order->product_name,
                'quantity' => $order->quantity,
                'payment_method' => $order->payment_method,
                'order_type' => $order->order_type,
                'status' => $order->status,
            ],
        ], 201);
    }
}
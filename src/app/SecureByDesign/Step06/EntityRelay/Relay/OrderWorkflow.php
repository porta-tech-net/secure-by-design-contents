<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\EntityRelay\Relay;

use App\SecureByDesign\Step06\EntityRelay\Shared\OrderStatus;
use DateTimeImmutable;
use DomainException;

final class OrderWorkflow
{
    private ?Payment $payment = null;
    private ?Shipment $shipment = null;
    private ?ProductReturn $productReturn = null;
    private ?Cancellation $cancellation = null;

    public function __construct(
        private readonly Order $order
    ) {
    }

    public function pay(
        string $paymentId,
        DateTimeImmutable $paidAt
    ): void {
        if (
            $this->payment !== null ||
            $this->cancellation !== null
        ) {
            throw new DomainException(
                'Order cannot be paid.'
            );
        }

        $this->payment = Payment::fromOrder(
            $this->order,
            $paymentId,
            $paidAt
        );
    }

    public function ship(
        string $trackingNumber,
        DateTimeImmutable $shippedAt
    ): void {
        if (
            $this->payment === null ||
            $this->shipment !== null ||
            $this->cancellation !== null
        ) {
            throw new DomainException(
                'Order cannot be shipped.'
            );
        }

        $this->shipment = Shipment::fromPayment(
            $this->payment,
            $trackingNumber,
            $shippedAt
        );
    }

    public function returnOrder(
        string $returnId,
        string $reason,
        DateTimeImmutable $returnedAt
    ): void {
        if (
            $this->shipment === null ||
            $this->productReturn !== null
        ) {
            throw new DomainException(
                'Order cannot be returned.'
            );
        }

        $this->productReturn =
            ProductReturn::fromShipment(
                $this->shipment,
                $returnId,
                $reason,
                $returnedAt
            );
    }

    public function cancel(
        string $reason,
        DateTimeImmutable $cancelledAt
    ): void {
        if (
            $this->payment !== null ||
            $this->cancellation !== null
        ) {
            throw new DomainException(
                'Order cannot be cancelled.'
            );
        }

        $this->cancellation = Cancellation::fromOrder(
            $this->order,
            $reason,
            $cancelledAt
        );
    }

    public function status(): OrderStatus
    {
        if ($this->cancellation !== null) {
            return OrderStatus::Cancelled;
        }

        if ($this->productReturn !== null) {
            return OrderStatus::Returned;
        }

        if ($this->shipment !== null) {
            return OrderStatus::Shipped;
        }

        if ($this->payment !== null) {
            return OrderStatus::Paid;
        }

        return OrderStatus::Pending;
    }

    public function order(): Order
    {
        return $this->order;
    }

    public function payment(): ?Payment
    {
        return $this->payment;
    }

    public function shipment(): ?Shipment
    {
        return $this->shipment;
    }

    public function productReturn(): ?ProductReturn
    {
        return $this->productReturn;
    }

    public function cancellation(): ?Cancellation
    {
        return $this->cancellation;
    }

    public function total(): int
    {
        return $this->order->total();
    }

    public function toArray(): array
    {
        $payment = $this->payment?->toArray() ?? [];

        $shipment = $this->shipment?->toArray() ?? [];

        $productReturn =
            $this->productReturn?->toArray() ?? [];

        $cancellation =
            $this->cancellation?->toArray() ?? [];

        return array_merge(
            $this->order->toArray(),
            [
                'status' => $this->status()->value,

                'payment_id' =>
                    $payment['payment_id'] ?? null,

                'paid_at' =>
                    $payment['paid_at'] ?? null,

                'tracking_number' =>
                    $shipment['tracking_number'] ?? null,

                'shipped_at' =>
                    $shipment['shipped_at'] ?? null,

                'return_id' =>
                    $productReturn['return_id'] ?? null,

                'return_reason' =>
                    $productReturn['return_reason'] ?? null,

                'returned_at' =>
                    $productReturn['returned_at'] ?? null,

                'cancellation_reason' =>
                    $cancellation['cancellation_reason']
                    ?? null,

                'cancelled_at' =>
                    $cancellation['cancelled_at'] ?? null,
            ]
        );
    }
}
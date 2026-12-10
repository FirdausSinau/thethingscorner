<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReservationStatus;
use App\Models\Order;
use App\Models\StockReservation;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    public function __construct(
        private StockService $stock,
        private OrderStatusService $statusService,
    ) {}

    /**
     * Lepas reservasi yang sudah lewat batas waktu.
     *
     * Urutan lock: order, reservasi, lalu varian. Urutan ini sama dengan
     * OrderStatusService supaya tidak terjadi deadlock.
     */
    public function releaseIfExpired(StockReservation $reservation): bool
    {
        return DB::transaction(function () use ($reservation): bool {
            $order = Order::query()
                ->whereKey($reservation->order_id)
                ->lockForUpdate()
                ->first();

            $current = StockReservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->first();

            if (! $order
                || ! $current
                || $current->status !== ReservationStatus::Active
                || $current->expires_at->isFuture()) {
                return false;
            }

            $movement = $this->stock->releaseReservation(
                reservation: $current,
                order: $order,
                status: ReservationStatus::Expired,
                note: 'Reservasi kedaluwarsa',
            );

            if (! $movement) {
                return false;
            }

            if ($order?->status === OrderStatus::MenungguPembayaran
                && ! StockReservation::query()
                    ->where('order_id', $order->id)
                    ->where('status', ReservationStatus::Active->value)
                    ->exists()) {
                $this->statusService->change(
                    $order,
                    OrderStatus::Kedaluwarsa,
                    null,
                    'Reservasi kedaluwarsa',
                    true,
                );
            }

            return true;
        });
    }
}

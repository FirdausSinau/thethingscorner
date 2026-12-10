<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuyerOrderActionService
{
    public function __construct(
        private OrderStatusService $statusService,
        private RefundService $refunds,
    ) {}

    public function cancel(Order $order, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $actor): Order {
            $locked = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [OrderStatus::MenungguPembayaran, OrderStatus::Dibayar], true)) {
                $this->fail("Pesanan {$locked->order_code} berstatus {$locked->status->label()} dan tidak bisa dibatalkan.");
            }

            if ($locked->status === OrderStatus::Dibayar) {
                $this->refunds->requestCancellation($locked, $actor);
            }

            return $this->statusService->change(
                $locked,
                OrderStatus::Dibatalkan,
                $actor,
                'Dibatalkan pembeli',
                buyerCancel: true,
            );
        }, 3);
    }

    public function confirm(Order $order, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $actor): Order {
            $locked = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== OrderStatus::Dikirim) {
                $this->fail("Pesanan {$locked->order_code} berstatus {$locked->status->label()} dan belum bisa dikonfirmasi diterima.");
            }

            if (in_array($locked->latestShipment?->status, [
                ShipmentStatus::Returned,
                ShipmentStatus::Lost,
                ShipmentStatus::Exception,
            ], true)) {
                $this->fail("Pesanan {$locked->order_code} punya kendala pengiriman dan tidak bisa dikonfirmasi diterima.");
            }

            return $this->statusService->change(
                $locked,
                OrderStatus::Selesai,
                $actor,
                'Dikonfirmasi diterima pembeli',
            );
        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }
}

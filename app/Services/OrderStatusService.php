<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReservationStatus;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\User;
use App\Notifications\OrderStatusChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    public function __construct(private StockService $stock) {}

    /**
     * Ubah status order dan sesuaikan stok dalam satu transaksi.
     *
     * Urutan lock: order, reservasi, lalu varian. Urutan ini sama dengan
     * ReservationService supaya tidak terjadi deadlock.
     */
    public function change(
        Order $order,
        OrderStatus $to,
        ?User $actor = null,
        ?string $note = null,
        bool $bySystem = false,
        bool $force = false,
        bool $buyerCancel = false,
    ): Order {
        return DB::transaction(function () use ($order, $to, $actor, $note, $bySystem, $force, $buyerCancel): Order {
            $order = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $from = $order->status;

            if ($from === $to) {
                return $order;
            }

            if ($to === OrderStatus::Kedaluwarsa && ! $bySystem) {
                $this->fail('Status Kedaluwarsa hanya bisa diatur otomatis oleh sistem.');
            }

            if ($buyerCancel) {
                if ($to !== OrderStatus::Dibatalkan) {
                    $this->fail('Pembatalan pembeli hanya bisa menuju status Dibatalkan.');
                }

                if (! in_array($from, [OrderStatus::MenungguPembayaran, OrderStatus::Dibayar], true)) {
                    $this->fail("Pesanan {$order->order_code} berstatus {$from->label()} dan tidak bisa dibatalkan pembeli.");
                }
            } elseif ($force) {
                if ($to !== OrderStatus::Dibatalkan || ! $actor?->isAdminMaster()) {
                    $this->fail('Pembatalan paksa hanya bisa dilakukan Admin Master.');
                }

                if ($from->isFinal()) {
                    $this->fail("{$order->order_code} sudah {$from->label()} dan tidak bisa dibatalkan lagi.");
                }

                if ($from === OrderStatus::Dikirim
                    && ! in_array($order->latestShipment?->status, [ShipmentStatus::Returned, ShipmentStatus::Lost], true)) {
                    $this->fail('Pembatalan setelah dikirim hanya bisa setelah paket dikembalikan atau dinyatakan hilang.');
                }
            } elseif (! $from->canTransitionTo($to)) {
                $this->fail($this->transitionMessage($order, $from, $to));
            }

            $this->syncStock($order, $from, $to, $actor);

            $order->status = $to;

            if ($from->isAwaitingPayment() && ! $to->isCancelled() && ! $order->paid_at) {
                $order->paid_at = now();
            }

            if ($to === OrderStatus::Selesai && ! $order->completed_at) {
                $order->completed_at = now();
            }

            $order->save();

            OrderStatusLog::create([
                'order_id' => $order->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'actor_id' => $actor?->id,
                'note' => $note,
            ]);

            try {
                $order->user?->notify(new OrderStatusChanged($order, $from, $to));
            } catch (\Throwable $e) {
                // Notifikasi tidak boleh membatalkan perubahan status yang sudah valid.
                report($e);
            }

            return $order;
        }, 3);
    }

    private function transitionMessage(Order $order, OrderStatus $from, OrderStatus $to): string
    {
        if ($from->isFinal()) {
            return "{$order->order_code} sudah {$from->label()} dan tidak bisa diubah lagi.";
        }

        $allowed = collect($from->manualNext())->map->label()->implode(', ');

        return "{$order->order_code}: {$from->label()} tidak bisa langsung menjadi {$to->label()}. Langkah yang diizinkan: {$allowed}.";
    }

    private function syncStock(Order $order, OrderStatus $from, OrderStatus $to, ?User $actor = null): void
    {
        $cancelling = $to->isCancelled();

        if ($from->isAwaitingPayment()) {
            $reservations = $order->reservations()->active()->lockForUpdate()->get();

            if ($reservations->isEmpty() && ! $cancelling) {
                $this->fail("Reservasi stok {$order->order_code} sudah tidak aktif (kedaluwarsa), jadi pembayaran tidak bisa dikonfirmasi.");
            }

            foreach ($reservations as $reservation) {
                if (! $cancelling) {
                    $this->stock->consumeReservation(
                        reservation: $reservation,
                        order: $order,
                        actor: $actor,
                        note: 'Pembayaran diterima',
                    );

                    continue;
                }

                $this->stock->releaseReservation(
                    reservation: $reservation,
                    order: $order,
                    status: $to === OrderStatus::Kedaluwarsa
                        ? ReservationStatus::Expired
                        : ReservationStatus::Released,
                    actor: $actor,
                    note: $to === OrderStatus::Kedaluwarsa
                        ? 'Reservasi kedaluwarsa'
                        : 'Pembatalan order',
                );
            }

            return;
        }

        if (! $cancelling) {
            return;
        }

        // Barang yang hilang di pengiriman tidak masuk kembali ke stok.
        if ($order->latestShipment?->status === ShipmentStatus::Lost) {
            return;
        }

        foreach ($order->items as $item) {
            $this->stock->restockOrderItem(
                order: $order,
                item: $item,
                actor: $actor,
                note: 'Stok order dikembalikan',
            );
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }
}

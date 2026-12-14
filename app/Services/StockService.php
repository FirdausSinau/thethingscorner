<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Ubah stok fisik varian. Stok tidak boleh lebih kecil dari jumlah yang sedang ditahan
     * untuk pesanan pembeli, supaya pembayaran nanti tidak membuat stok negatif.
     */
    public function setPhysicalStock(
        ProductVariant $variant,
        int $stock,
        ?User $actor = null,
        ?string $note = null,
        string $source = StockMovement::SOURCE_ADMIN,
    ): ProductVariant {
        if ($stock < 0) {
            $this->fail('Stok tidak boleh negatif.');
        }

        return DB::transaction(function () use ($variant, $stock, $actor, $note, $source): ProductVariant {
            $locked = ProductVariant::query()
                ->whereKey($variant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($stock < $locked->stock_reserved) {
                $this->fail("Stok tidak boleh kurang dari {$locked->stock_reserved} pasang yang sedang ditahan untuk pesanan pembeli.");
            }

            $before = $locked->stock;

            if ($stock === $before) {
                return $locked;
            }

            $locked->update(['stock' => $stock]);

            $this->record(
                variant: $locked,
                type: StockMovement::TYPE_ADJUSTMENT,
                source: $source,
                qtyDelta: $stock - $before,
                stockBefore: $before,
                stockAfter: $stock,
                reservedBefore: $locked->stock_reserved,
                reservedAfter: $locked->stock_reserved,
                actor: $actor,
                note: $note,
            );

            return $locked;
        });
    }

    public function setInitialStock(
        ProductVariant $variant,
        int $stock,
        ?string $note = 'Stok awal',
        string $source = StockMovement::SOURCE_SEED,
    ): ProductVariant {
        if ($stock < 0) {
            $this->fail('Stok tidak boleh negatif.');
        }

        return DB::transaction(function () use ($variant, $stock, $note, $source): ProductVariant {
            $locked = ProductVariant::query()
                ->whereKey($variant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $before = $locked->stock;

            if ($stock === $before) {
                return $locked;
            }

            $locked->update(['stock' => $stock]);

            $this->record(
                variant: $locked,
                type: StockMovement::TYPE_INITIAL,
                source: $source,
                qtyDelta: $stock - $before,
                stockBefore: $before,
                stockAfter: $stock,
                reservedBefore: $locked->stock_reserved,
                reservedAfter: $locked->stock_reserved,
                note: $note,
            );

            return $locked;
        });
    }

    /**
     * Catat saldo awal untuk varian yang belum punya riwayat stok sama sekali.
     * Metode ini tidak mengubah stok fisik; hanya menulis baseline ke ledger.
     */
    public function recordOpeningBalance(ProductVariant $variant, ?string $note = 'Saldo awal backfill'): ?StockMovement
    {
        return DB::transaction(function () use ($variant, $note): ?StockMovement {
            $locked = ProductVariant::query()
                ->whereKey($variant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (StockMovement::query()->where('variant_id', $locked->id)->exists()) {
                return null;
            }

            return $this->record(
                variant: $locked,
                type: StockMovement::TYPE_INITIAL,
                source: StockMovement::SOURCE_BACKFILL,
                qtyDelta: $locked->stock,
                stockBefore: 0,
                stockAfter: $locked->stock,
                reservedBefore: 0,
                reservedAfter: $locked->stock_reserved,
                idempotencyKey: "opening:{$locked->id}",
                note: $note,
            );
        });
    }

    public function reserve(
        Order $order,
        ProductVariant $variant,
        int $qty,
        string $source = StockMovement::SOURCE_WEB,
        ?string $idempotencyKey = null,
        ?User $actor = null,
    ): StockMovement {
        if ($qty < 1) {
            $this->fail('Jumlah reservasi minimal 1.');
        }

        return DB::transaction(function () use ($order, $variant, $qty, $source, $idempotencyKey, $actor): StockMovement {
            if ($idempotencyKey && ($existing = $this->findMovement($idempotencyKey))) {
                return $existing;
            }

            $locked = ProductVariant::query()
                ->whereKey($variant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $available = max(0, $locked->stock - $locked->stock_reserved - $locked->stock_buffer);

            if ($qty > $available) {
                $this->fail("Stok tersedia untuk {$locked->sku} hanya {$available}.");
            }

            $reservedBefore = $locked->stock_reserved;
            $locked->increment('stock_reserved', $qty);

            return $this->record(
                variant: $locked,
                type: StockMovement::TYPE_RESERVATION,
                source: $source,
                qtyDelta: 0,
                stockBefore: $locked->stock,
                stockAfter: $locked->stock,
                reservedBefore: $reservedBefore,
                reservedAfter: $reservedBefore + $qty,
                referenceType: 'order',
                referenceId: $order->id,
                actor: $actor,
                idempotencyKey: $idempotencyKey,
                note: "Reservasi order {$order->order_code}",
            );
        });
    }

    public function releaseReservation(
        StockReservation $reservation,
        Order $order,
        ReservationStatus $status = ReservationStatus::Released,
        ?User $actor = null,
        ?string $note = null,
        string $source = StockMovement::SOURCE_SYSTEM,
    ): ?StockMovement {
        return DB::transaction(function () use ($reservation, $order, $status, $actor, $note, $source): ?StockMovement {
            $current = StockReservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->first();

            if (! $current || $current->status !== ReservationStatus::Active) {
                return null;
            }

            $key = "reservation:{$current->id}:release";

            if ($existing = $this->findMovement($key)) {
                return $existing;
            }

            $variant = ProductVariant::query()
                ->whereKey($current->variant_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($variant->stock_reserved < $current->qty) {
                $this->fail("Stok yang ditahan untuk {$variant->sku} lebih kecil dari reservasi.");
            }

            $reservedBefore = $variant->stock_reserved;
            $variant->decrement('stock_reserved', $current->qty);
            $current->update(['status' => $status]);

            return $this->record(
                variant: $variant,
                type: StockMovement::TYPE_RELEASE,
                source: $source,
                qtyDelta: 0,
                stockBefore: $variant->stock,
                stockAfter: $variant->stock,
                reservedBefore: $reservedBefore,
                reservedAfter: $reservedBefore - $current->qty,
                referenceType: 'order',
                referenceId: $order->id,
                actor: $actor,
                idempotencyKey: $key,
                note: $note ?? "Reservasi order {$order->order_code} dilepas",
            );
        });
    }

    public function consumeReservation(
        StockReservation $reservation,
        Order $order,
        ?User $actor = null,
        ?string $note = null,
        string $source = StockMovement::SOURCE_SYSTEM,
    ): ?StockMovement {
        return DB::transaction(function () use ($reservation, $order, $actor, $note, $source): ?StockMovement {
            $current = StockReservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->first();

            if (! $current || $current->status !== ReservationStatus::Active) {
                return null;
            }

            $key = "reservation:{$current->id}:consume";

            if ($existing = $this->findMovement($key)) {
                return $existing;
            }

            $variant = ProductVariant::query()
                ->whereKey($current->variant_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($variant->stock < $current->qty) {
                $this->fail("Stok fisik {$variant->sku} ({$variant->stock}) kurang dari pesanan ({$current->qty}). Perbarui stok dulu.");
            }

            if ($variant->stock_reserved < $current->qty) {
                $this->fail("Stok yang ditahan untuk {$variant->sku} lebih kecil dari reservasi.");
            }

            $stockBefore = $variant->stock;
            $reservedBefore = $variant->stock_reserved;

            $variant->decrement('stock', $current->qty);
            $variant->decrement('stock_reserved', $current->qty);
            $current->update(['status' => ReservationStatus::Consumed]);

            return $this->record(
                variant: $variant,
                type: StockMovement::TYPE_SALE,
                source: $source,
                qtyDelta: -$current->qty,
                stockBefore: $stockBefore,
                stockAfter: $stockBefore - $current->qty,
                reservedBefore: $reservedBefore,
                reservedAfter: $reservedBefore - $current->qty,
                referenceType: 'order',
                referenceId: $order->id,
                actor: $actor,
                idempotencyKey: $key,
                note: $note ?? "Pembayaran order {$order->order_code}",
            );
        });
    }

    public function restockOrderItem(
        Order $order,
        OrderItem $item,
        ?User $actor = null,
        ?string $note = null,
        string $source = StockMovement::SOURCE_SYSTEM,
    ): StockMovement {
        return DB::transaction(function () use ($order, $item, $actor, $note, $source): StockMovement {
            $key = "order:{$order->id}:item:{$item->id}:restock";

            if ($existing = $this->findMovement($key)) {
                return $existing;
            }

            $variant = ProductVariant::query()
                ->whereKey($item->variant_id)
                ->lockForUpdate()
                ->firstOrFail();

            $stockBefore = $variant->stock;
            $variant->increment('stock', $item->qty);

            return $this->record(
                variant: $variant,
                type: StockMovement::TYPE_RETURN,
                source: $source,
                qtyDelta: $item->qty,
                stockBefore: $stockBefore,
                stockAfter: $stockBefore + $item->qty,
                reservedBefore: $variant->stock_reserved,
                reservedAfter: $variant->stock_reserved,
                referenceType: 'order',
                referenceId: $order->id,
                actor: $actor,
                idempotencyKey: $key,
                note: $note ?? "Stok order {$order->order_code} dikembalikan",
            );
        });
    }

    private function record(
        ProductVariant $variant,
        string $type,
        string $source,
        int $qtyDelta,
        int $stockBefore,
        int $stockAfter,
        int $reservedBefore,
        int $reservedAfter,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?User $actor = null,
        ?string $idempotencyKey = null,
        ?string $note = null,
    ): StockMovement {
        return StockMovement::create([
            'variant_id' => $variant->id,
            'type' => $type,
            'source' => $source,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'qty_delta' => $qtyDelta,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'reserved_before' => $reservedBefore,
            'reserved_after' => $reservedAfter,
            'actor_id' => $actor?->id,
            'idempotency_key' => $idempotencyKey,
            'note' => $note,
        ]);
    }

    private function findMovement(string $key): ?StockMovement
    {
        return StockMovement::query()->where('idempotency_key', $key)->first();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['stock' => $message]);
    }
}

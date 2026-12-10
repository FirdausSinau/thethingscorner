<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class RefundService
{
    public function __construct(
        private OrderStatusService $statusService,
        private StockService $stock,
    ) {}

    /**
     * Proses refund oleh Admin Master. Refund dicatat di `refunds`,
     * bukan dengan mengubah order `SELESAI` menjadi `DIBATALKAN`.
     */
    public function process(
        Order $order,
        User $admin,
        string $type,
        int $amount,
        string $reason,
        ?UploadedFile $evidence = null,
        ?string $notes = null,
        bool $requireEvidence = true,
        bool $requireTerms = true,
        bool $termsAccepted = false,
    ): Refund {
        if (! $admin->isAdminMaster() || ! $admin->is_active) {
            throw new AuthorizationException('Refund hanya bisa dilakukan Admin Master.');
        }

        if (! in_array($type, [
            Refund::TYPE_BEFORE_SHIPMENT,
            Refund::TYPE_AFTER_DELIVERY,
            Refund::TYPE_RETURNED,
            Refund::TYPE_LOST,
        ], true)) {
            $this->fail('Tipe refund tidak dikenal.');
        }

        if ($amount < 1) {
            $this->fail('Nominal refund harus lebih dari 0.');
        }

        $reason = trim($reason);

        if ($reason === '') {
            $this->fail('Alasan refund wajib diisi.');
        }

        if ($requireTerms && in_array($type, [
            Refund::TYPE_AFTER_DELIVERY,
            Refund::TYPE_RETURNED,
            Refund::TYPE_LOST,
        ], true) && ! $termsAccepted) {
            $this->fail('Persetujuan T&C refund wajib dicentang.');
        }

        $evidenceRequired = $requireEvidence && in_array($type, [
            Refund::TYPE_AFTER_DELIVERY,
            Refund::TYPE_LOST,
        ], true);

        if ($evidenceRequired && ! $evidence) {
            $this->fail('Bukti refund wajib diunggah untuk tipe ini.');
        }

        $evidencePath = $evidence ? $this->storeEvidence($evidence) : null;

        try {
            return DB::transaction(function () use (
                $order,
                $admin,
                $type,
                $amount,
                $reason,
                $evidencePath,
                $notes,
                $requireEvidence,
            ): Refund {
                $lockedOrder = Order::query()
                    ->whereKey($order->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $payment = Payment::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('status', PaymentStatus::Paid->value)
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if (! $payment) {
                    $this->fail("Pesanan {$lockedOrder->order_code} tidak punya pembayaran lunas yang bisa direfund.");
                }

                $alreadyRefunded = (int) Refund::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('status', Refund::STATUS_PROCESSED)
                    ->sum('amount');

                $refundable = $payment->amount - $alreadyRefunded;

                if ($amount > $refundable) {
                    $this->fail('Nominal refund melebihi sisa dana yang bisa dikembalikan.');
                }

                $this->assertEligible($lockedOrder, $type, (bool) $evidencePath, $requireEvidence);

                $refund = Refund::create([
                    'order_id' => $lockedOrder->id,
                    'payment_id' => $payment->id,
                    'type' => $type,
                    'amount' => $amount,
                    'reason' => $reason,
                    'evidence_path' => $evidencePath,
                    'status' => Refund::STATUS_PROCESSED,
                    'requested_by' => $admin->id,
                    'reviewed_by' => $admin->id,
                    'processed_at' => now(),
                    'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                ]);

                $payment->update([
                    'status' => PaymentStatus::Refunded,
                    'verified_by' => $payment->verified_by ?? $admin->id,
                    'refunded_at' => now(),
                    'refunded_by' => $admin->id,
                ]);

                $this->applyOrderState($lockedOrder, $type, $admin, $reason);

                return $refund;
            }, 3);
        } catch (Throwable $e) {
            if ($evidencePath) {
                Storage::disk($this->disk())->delete($evidencePath);
            }

            throw $e;
        }
    }

    private function assertEligible(Order $order, string $type, bool $hasEvidence, bool $requireEvidence): void
    {
        $shipment = $order->latestShipment;

        $eligible = match ($type) {
            Refund::TYPE_BEFORE_SHIPMENT => in_array($order->status, [
                OrderStatus::Dibayar,
                OrderStatus::Dikemas,
                OrderStatus::Dipending,
            ], true),
            Refund::TYPE_AFTER_DELIVERY => $order->status === OrderStatus::Selesai,
            Refund::TYPE_RETURNED => $shipment?->status === ShipmentStatus::Returned,
            Refund::TYPE_LOST => $shipment?->status === ShipmentStatus::Lost,
            default => false,
        };

        if (! $eligible) {
            $this->fail($this->eligibilityMessage($order, $type));
        }

        if ($requireEvidence && in_array($type, [Refund::TYPE_AFTER_DELIVERY, Refund::TYPE_LOST], true) && ! $hasEvidence) {
            $this->fail('Bukti refund wajib diunggah untuk tipe ini.');
        }
    }

    private function applyOrderState(Order $order, string $type, User $admin, string $reason): void
    {
        if ($type === Refund::TYPE_AFTER_DELIVERY) {
            return;
        }

        if ($type === Refund::TYPE_RETURNED && $order->status === OrderStatus::Selesai) {
            foreach ($order->items as $item) {
                $this->stock->restockOrderItem(
                    order: $order,
                    item: $item,
                    actor: $admin,
                    note: 'Refund: barang retur diterima',
                );
            }

            return;
        }

        if (in_array($order->status, [
            OrderStatus::Dibatalkan,
            OrderStatus::Kedaluwarsa,
            OrderStatus::Selesai,
        ], true)) {
            return;
        }

        $this->statusService->change(
            $order,
            OrderStatus::Dibatalkan,
            $admin,
            'Refund: '.$reason,
            force: true,
        );
    }

    private function eligibilityMessage(Order $order, string $type): string
    {
        return match ($type) {
            Refund::TYPE_BEFORE_SHIPMENT => "Pesanan {$order->order_code} berstatus {$order->status->label()}; refund sebelum kirim hanya untuk pesanan yang belum dikirim.",
            Refund::TYPE_AFTER_DELIVERY => "Refund setelah diterima hanya untuk pesanan SELESAI. Status saat ini {$order->status->label()}.",
            Refund::TYPE_RETURNED => 'Refund retur hanya setelah status pengiriman RETURNED.',
            Refund::TYPE_LOST => 'Refund hilang hanya setelah status pengiriman LOST.',
            default => 'Refund tidak bisa diproses.',
        };
    }

    private function storeEvidence(UploadedFile $file): string
    {
        if (! $file->isValid()) {
            $this->fail('File bukti refund tidak valid.');
        }

        $maxBytes = (int) config('refund.evidence_max_kb', 2048) * 1024;

        if ($file->getSize() > $maxBytes) {
            $this->fail('Ukuran bukti refund melebihi batas.');
        }

        $mime = (string) $file->getMimeType();

        if (! in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true)) {
            $this->fail('Bukti refund harus berupa JPG, PNG, atau PDF.');
        }

        $path = $file->store('refund-evidence', $this->disk());

        if (! $path) {
            $this->fail('Bukti refund gagal disimpan.');
        }

        return $path;
    }

    private function disk(): string
    {
        return (string) config('refund.evidence_disk', 'local');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}

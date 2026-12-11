<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentStatus;
use App\Models\IntegrationLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Notifications\RefundStatusChanged;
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

                $this->assertNoExistingRefund($lockedOrder);

                if ($amount !== $payment->amount) {
                    $this->fail('Refund Fase 1 harus mengembalikan seluruh nominal pembayaran.');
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

                $this->finalizeRefund(
                    refund: $refund,
                    order: $lockedOrder,
                    payment: $payment,
                    admin: $admin,
                    event: 'refund.processed',
                );

                return $refund;
            }, 3);
        } catch (Throwable $e) {
            if ($evidencePath) {
                Storage::disk($this->disk())->delete($evidencePath);
            }

            throw $e;
        }
    }

    /**
     * Buat request refund pembatalan pesanan yang sudah dibayar.
     * Tidak mengubah payment, order, atau stok.
     */
    public function requestCancellation(Order $order, ?User $requester = null): Refund
    {
        return DB::transaction(function () use ($order, $requester): Refund {
            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::Dibayar) {
                $this->fail("Pesanan {$lockedOrder->order_code} berstatus {$lockedOrder->status->label()} dan tidak bisa mengajukan refund pembatalan.");
            }

            $payment = Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', PaymentStatus::Paid->value)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                $this->fail("Pesanan {$lockedOrder->order_code} tidak punya pembayaran lunas.");
            }

            $this->assertNoExistingRefund($lockedOrder);

            return Refund::create([
                'order_id' => $lockedOrder->id,
                'payment_id' => $payment->id,
                'type' => Refund::TYPE_BEFORE_SHIPMENT,
                'amount' => $payment->amount,
                'reason' => 'Pembeli membatalkan pesanan setelah pembayaran',
                'status' => Refund::STATUS_REQUESTED,
                'requested_by' => $requester?->id,
            ]);
        }, 3);
    }

    /**
     * Request refund dari pembeli. Belum mengubah payment/order/stok.
     */
    public function request(
        Order $order,
        ?User $requester,
        string $type,
        int $amount,
        string $reason,
        ?UploadedFile $evidence = null,
        bool $termsAccepted = false,
    ): Refund {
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

        if (! $termsAccepted) {
            $this->fail('Persetujuan T&C refund wajib dicentang.');
        }

        if (in_array($type, [Refund::TYPE_AFTER_DELIVERY, Refund::TYPE_LOST], true) && ! $evidence) {
            $this->fail('Bukti refund wajib diunggah untuk tipe ini.');
        }

        $evidencePath = $evidence ? $this->storeEvidence($evidence) : null;

        try {
            return DB::transaction(function () use (
                $order,
                $requester,
                $type,
                $amount,
                $reason,
                $evidencePath,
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
                    $this->fail("Pesanan {$lockedOrder->order_code} tidak punya pembayaran lunas.");
                }

                if ($amount > $payment->amount) {
                    $this->fail('Nominal refund melebihi nominal pembayaran.');
                }

                if ($amount !== $payment->amount) {
                    $this->fail('Refund Fase 1 harus mengembalikan seluruh nominal pembayaran.');
                }

                $this->assertNoExistingRefund($lockedOrder);
                $this->assertEligible($lockedOrder, $type, (bool) $evidencePath, true);

                return Refund::create([
                    'order_id' => $lockedOrder->id,
                    'payment_id' => $payment->id,
                    'type' => $type,
                    'amount' => $amount,
                    'reason' => $reason,
                    'evidence_path' => $evidencePath,
                    'status' => Refund::STATUS_REQUESTED,
                    'requested_by' => $requester?->id,
                ]);
            }, 3);
        } catch (Throwable $e) {
            if ($evidencePath) {
                Storage::disk($this->disk())->delete($evidencePath);
            }

            throw $e;
        }
    }

    public function approve(Refund $refund, User $admin, ?string $notes = null): void
    {
        if (! $admin->isAdminMaster() || ! $admin->is_active) {
            throw new AuthorizationException('Refund hanya bisa diproses Admin Master.');
        }

        DB::transaction(function () use ($refund, $admin, $notes): void {
            $lockedRefund = Refund::query()
                ->whereKey($refund->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRefund->status !== Refund::STATUS_REQUESTED) {
                $this->fail("Refund #{$lockedRefund->id} berstatus {$lockedRefund->status} dan tidak bisa disetujui.");
            }

            $order = Order::query()
                ->whereKey($lockedRefund->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            $payment = Payment::query()
                ->whereKey($lockedRefund->payment_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payment->status !== PaymentStatus::Paid) {
                $this->fail("Pembayaran {$payment->external_id} berstatus {$payment->status->label()} dan tidak bisa direfund.");
            }

            if ($lockedRefund->amount !== $payment->amount) {
                $this->fail('Refund Fase 1 harus mengembalikan seluruh nominal pembayaran.');
            }

            $isCancellation = $lockedRefund->type === Refund::TYPE_BEFORE_SHIPMENT
                && $order->status === OrderStatus::Dibatalkan;

            if (! $isCancellation) {
                $this->assertEligible(
                    $order,
                    $lockedRefund->type,
                    (bool) $lockedRefund->evidence_path,
                    true,
                );
            }

            $this->finalizeRefund(
                refund: $lockedRefund,
                order: $order,
                payment: $payment,
                admin: $admin,
                event: 'refund.approved',
                skipOrderState: $isCancellation,
                notes: $notes,
            );
        }, 3);
    }

    public function reject(Refund $refund, User $admin, string $notes): void
    {
        if (! $admin->isAdminMaster() || ! $admin->is_active) {
            throw new AuthorizationException('Refund hanya bisa diproses Admin Master.');
        }

        $notes = trim($notes);

        if ($notes === '') {
            $this->fail('Alasan penolakan refund wajib diisi.');
        }

        DB::transaction(function () use ($refund, $admin, $notes): void {
            $lockedRefund = Refund::query()
                ->whereKey($refund->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRefund->status !== Refund::STATUS_REQUESTED) {
                $this->fail("Refund #{$lockedRefund->id} berstatus {$lockedRefund->status} dan tidak bisa ditolak.");
            }

            $order = Order::query()->whereKey($lockedRefund->order_id)->firstOrFail();

            $lockedRefund->update([
                'status' => Refund::STATUS_REJECTED,
                'reviewed_by' => $admin->id,
                'processed_at' => now(),
                'notes' => $notes,
            ]);

            $payment = Payment::query()->whereKey($lockedRefund->payment_id)->firstOrFail();

            $this->logRefund(
                event: 'refund.rejected',
                refund: $lockedRefund,
                order: $order,
                payment: $payment,
                admin: $admin,
            );

            $this->notifyRefund($order, $lockedRefund);
        }, 3);
    }

    private function finalizeRefund(
        Refund $refund,
        Order $order,
        Payment $payment,
        User $admin,
        string $event,
        bool $skipOrderState = false,
        ?string $notes = null,
    ): void {
        $payment->update([
            'status' => PaymentStatus::Refunded,
            'verified_by' => $payment->verified_by ?? $admin->id,
            'refunded_at' => now(),
            'refunded_by' => $admin->id,
        ]);

        if (! $skipOrderState) {
            $this->applyOrderState($order, $refund->type, $admin, $refund->reason);
        }

        $refund->update([
            'status' => Refund::STATUS_PROCESSED,
            'reviewed_by' => $admin->id,
            'processed_at' => now(),
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : $refund->notes,
        ]);

        $this->logRefund(
            event: $event,
            refund: $refund,
            order: $order,
            payment: $payment,
            admin: $admin,
        );

        $this->notifyRefund($order, $refund);
    }

    private function logRefund(
        string $event,
        Refund $refund,
        Order $order,
        Payment $payment,
        User $admin,
        string $status = IntegrationLog::STATUS_PROCESSED,
    ): void {
        IntegrationLog::create([
            'provider' => $payment->provider,
            'type' => 'refund',
            'event' => $event,
            'external_id' => $payment->external_id,
            'status' => $status,
            'payload' => [
                'order_code' => $order->order_code,
                'refund_id' => $refund->id,
                'refund_type' => $refund->type,
                'amount' => $refund->amount,
                'actor_id' => $admin->id,
            ],
            'message' => $refund->notes,
        ]);
    }

    private function assertNoExistingRefund(Order $order): void
    {
        $exists = Refund::query()
            ->where('order_id', $order->id)
            ->whereIn('status', [
                Refund::STATUS_REQUESTED,
                Refund::STATUS_APPROVED,
                Refund::STATUS_PROCESSED,
            ])
            ->exists();

        if ($exists) {
            $this->fail("Pesanan {$order->order_code} sudah punya refund.");
        }
    }

    private function notifyRefund(Order $order, Refund $refund): void
    {
        try {
            $order->user?->notify(new RefundStatusChanged($order, $refund));
        } catch (Throwable $e) {
            report($e);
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
                OrderStatus::Dibatalkan,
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

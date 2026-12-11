@php
    $payment = $order->latestPayment;
    $shipmentStatus = $order->latestShipment?->status;
    $processed = $order->refunds->where('status', \App\Models\Refund::STATUS_PROCESSED);
    $requested = $order->refunds->where('status', \App\Models\Refund::STATUS_REQUESTED);
    $displayRefunds = $order->refunds->where('status', '!=', \App\Models\Refund::STATUS_REQUESTED);
    $refunded = $processed->sum('amount');
    $refundable = max(0, (int) ($payment?->amount ?? 0) - $refunded);

    $types = [];

    if (in_array($order->status, [\App\Enums\OrderStatus::Dibayar, \App\Enums\OrderStatus::Dikemas, \App\Enums\OrderStatus::Dipending, \App\Enums\OrderStatus::Dibatalkan], true)) {
        $types[\App\Models\Refund::TYPE_BEFORE_SHIPMENT] = 'Refund sebelum kirim';
    }

    if ($order->status === \App\Enums\OrderStatus::Selesai) {
        $types[\App\Models\Refund::TYPE_AFTER_DELIVERY] = 'Refund setelah diterima';
    }

    if ($shipmentStatus === \App\Enums\ShipmentStatus::Returned && $order->status !== \App\Enums\OrderStatus::Dibatalkan) {
        $types[\App\Models\Refund::TYPE_RETURNED] = 'Refund barang retur';
    }

    if ($shipmentStatus === \App\Enums\ShipmentStatus::Lost && $order->status !== \App\Enums\OrderStatus::Dibatalkan) {
        $types[\App\Models\Refund::TYPE_LOST] = 'Refund paket hilang';
    }

    $canRefund = auth()->user()->isAdminMaster()
        && $payment?->status === \App\Enums\PaymentStatus::Paid
        && $refundable > 0
        && $types !== []
        && $requested->isEmpty();
@endphp

<section class="mt-6 rounded-2xl border border-border bg-surface p-5">
    <h2 class="font-display text-xl text-primary-dark">Refund</h2>

    @if ($requested->isNotEmpty())
        <div class="mt-4 space-y-3">
            @foreach ($requested as $refund)
                <div class="rounded-xl border border-warning/30 bg-warning/10 px-4 py-3 text-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold">{{ $refund->typeLabel() }} · menunggu persetujuan</p>
                            <p class="text-xs text-muted">{{ $refund->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <p class="font-semibold">Rp {{ number_format($refund->amount, 0, ',', '.') }}</p>
                    </div>
                    <p class="mt-2 text-muted">{{ $refund->reason }}</p>
                    @if ($refund->evidence_path)
                        <a href="{{ route('admin.orders.refund.evidence', [$order, $refund]) }}"
                           class="mt-2 inline-flex text-xs font-semibold text-primary underline">
                            Lihat bukti refund
                        </a>
                    @endif

                    @if (auth()->user()->isAdminMaster())
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            <form method="POST" action="{{ route('admin.orders.refund.approve', [$order, $refund]) }}" class="space-y-2">
                                @csrf
                                <input name="notes" maxlength="1000" placeholder="Catatan persetujuan"
                                       class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                                <button type="submit" class="min-h-10 rounded-lg bg-success px-4 py-2 text-sm font-semibold text-white">
                                    Setujui refund
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.orders.refund.reject', [$order, $refund]) }}" class="space-y-2">
                                @csrf
                                <input name="notes" required maxlength="1000" placeholder="Alasan penolakan"
                                       class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                                <button type="submit" class="min-h-10 rounded-lg bg-danger px-4 py-2 text-sm font-semibold text-white">
                                    Tolak refund
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if ($displayRefunds->isEmpty())
        <p class="mt-2 text-sm text-muted">Belum ada refund untuk pesanan ini.</p>
    @else
        <div class="mt-4 space-y-3">
            @foreach ($displayRefunds as $refund)
                <div class="rounded-xl border border-border bg-bg px-4 py-3 text-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold">{{ $refund->typeLabel() }}</p>
                            <p class="text-xs text-muted">
                                {{ $refund->created_at->format('d/m/Y H:i') }}
                                @if ($refund->reviewer)
                                    · oleh {{ $refund->reviewer->name }}
                                @endif
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold">Rp {{ number_format($refund->amount, 0, ',', '.') }}</p>
                            <p class="text-xs text-muted">{{ $refund->statusLabel() }}</p>
                        </div>
                    </div>
                    <p class="mt-2 text-muted">{{ $refund->reason }}</p>
                    @if ($refund->notes)
                        <p class="mt-1 text-xs text-muted">Catatan: {{ $refund->notes }}</p>
                    @endif
                    @if ($refund->evidence_path)
                        <a href="{{ route('admin.orders.refund.evidence', [$order, $refund]) }}"
                           class="mt-2 inline-flex text-xs font-semibold text-primary underline">
                            Lihat bukti refund
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if ($canRefund)
        <form method="POST" action="{{ route('admin.orders.refund', $order) }}" enctype="multipart/form-data"
              class="mt-5 space-y-4 border-t border-border pt-4">
            @csrf

            @if ($errors->any())
                <div class="rounded-xl border border-danger/20 bg-danger/5 px-3 py-2 text-sm text-danger">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="refund_type" class="block text-xs font-medium text-muted">Tipe refund</label>
                    <select id="refund_type" name="type" required
                            class="mt-1 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="refund_amount" class="block text-xs font-medium text-muted">Nominal</label>
                    <input id="refund_amount" name="amount" type="number" min="1" max="{{ $refundable }}"
                           value="{{ old('amount', $refundable) }}" readonly required
                           class="mt-1 w-full rounded-lg border border-border bg-bg px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-muted">Refund Fase 1 penuh; nominal mengikuti sisa pembayaran.</p>
                </div>
            </div>

            <div>
                <label for="refund_reason" class="block text-xs font-medium text-muted">Alasan</label>
                <textarea id="refund_reason" name="reason" rows="3" required
                          class="mt-1 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">{{ old('reason') }}</textarea>
            </div>

            <div>
                <label for="refund_evidence" class="block text-xs font-medium text-muted">Bukti refund</label>
                <input id="refund_evidence" name="evidence" type="file" accept="image/jpeg,image/png,application/pdf"
                       class="mt-1 block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-muted">Wajib untuk refund setelah diterima dan paket hilang. JPG, PNG, atau PDF maksimal 2 MB.</p>
            </div>

            <div>
                <label for="refund_notes" class="block text-xs font-medium text-muted">Catatan internal</label>
                <textarea id="refund_notes" name="notes" rows="2"
                          class="mt-1 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">{{ old('notes') }}</textarea>
            </div>

            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="terms" value="1" required
                       class="mt-0.5 h-4 w-4 rounded border-border">
                <span>Saya sudah memeriksa bukti dan menyetujui T&C refund yang berlaku.</span>
            </label>

            <button type="submit"
                    class="min-h-11 rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-dark">
                Proses refund
            </button>
        </form>
    @elseif (! $payment)
        <p class="mt-3 text-sm text-muted">Refund tersedia setelah pembayaran lunas.</p>
    @elseif ($payment->status !== \App\Enums\PaymentStatus::Paid)
        <p class="mt-3 text-sm text-muted">Pembayaran belum lunas atau sudah direfund.</p>
    @endif
</section>

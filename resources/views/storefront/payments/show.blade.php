@extends('layouts.storefront')

@section('title', 'Pembayaran ' . $order->order_code . ' · Thethingscorner')

@section('content')
    @php
        $isPending = $payment?->status === \App\Enums\PaymentStatus::Pending;
        $isManual = $payment?->method === \App\Enums\PaymentMethod::ManualTransfer;
    @endphp

    <section class="mx-auto w-full max-w-3xl px-5 py-10 md:px-8">
        <a href="{{ route('orders.show', ['order' => $order->order_code]) }}"
           class="text-sm text-muted hover:text-primary-dark">&larr; Detail pesanan</a>

        <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="font-display text-3xl text-primary-dark">Pembayaran</h1>
                <p class="mt-1 text-sm text-muted">{{ $order->order_code }}</p>
            </div>

            @if ($payment)
                <x-payment-status-badge :status="$payment->status" />
            @endif
        </div>

        @if (! $payment)
            <div class="mt-6 rounded-2xl border border-border bg-surface p-6 text-sm">
                <p class="font-medium">Pesanan ini tidak membutuhkan pembayaran saat ini.</p>
                <p class="mt-2 text-muted">
                    Status pesanan: {{ $order->status->label() }}.
                    Kembali ke detail pesanan untuk melihat informasi terbaru.
                </p>
            </div>
        @else
            <div class="mt-6 rounded-2xl border border-border bg-surface p-6">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-muted">Total tagihan</p>
                        <p class="mt-1 font-display text-3xl text-primary-dark">
                            Rp {{ number_format($payment->amount, 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-sm text-muted">
                            {{ $payment->method->label() }} &middot; {{ $payment->external_id }}
                        </p>
                    </div>

                    @if ($isPending && $payment->expires_at)
                        <p class="text-right text-sm text-muted">
                            Bayar sebelum<br>
                            <strong class="text-ink"
                                    data-countdown
                                    data-expires-at="{{ $payment->expires_at->toIso8601String() }}">
                                {{ $payment->expires_at->format('d/m/Y H:i') }}
                            </strong>
                        </p>
                    @endif
                </div>

                @if ($payment->status === \App\Enums\PaymentStatus::Paid)
                    <div class="mt-5 rounded-xl border border-success/20 bg-success/5 px-4 py-3 text-sm text-success">
                        Pembayaran sudah diterima. Pesanan akan diproses oleh admin.
                    </div>
                @elseif ($payment->status === \App\Enums\PaymentStatus::Expired)
                    <div class="mt-5 rounded-xl border border-danger/20 bg-danger/5 px-4 py-3 text-sm text-danger">
                        Batas pembayaran sudah lewat dan pembayaran kedaluwarsa.
                    </div>
                @elseif ($payment->status === \App\Enums\PaymentStatus::Failed)
                    <div class="mt-5 rounded-xl border border-danger/20 bg-danger/5 px-4 py-3 text-sm text-danger">
                        Pembayaran gagal. Silakan hubungi admin jika dana sudah terpotong.
                    </div>
                @elseif ($payment->status === \App\Enums\PaymentStatus::Refunded)
                    <div class="mt-5 rounded-xl border border-info/20 bg-info/5 px-4 py-3 text-sm text-info">
                        Dana pembayaran sudah dikembalikan.
                    </div>
                @elseif ($isPending)
                    @if ($isManual)
                        @include('storefront.payments.partials.manual-transfer', ['order' => $order, 'payment' => $payment])
                    @else
                        @include('storefront.payments.partials.payment-code', ['payment' => $payment])
                    @endif

                    @if (config('payment.fake.enabled'))
                        <div class="mt-6 border-t border-border pt-4">
                            <p class="text-xs text-muted">
                                Mode demo: tombol ini menandai pembayaran lunas tanpa provider asli.
                            </p>

                            <form method="POST"
                                  action="{{ route('payments.simulate', ['order' => $order->order_code]) }}"
                                  class="mt-3">
                                @csrf
                                <button type="submit"
                                        class="rounded-full border border-primary/30 px-4 py-2 text-sm font-medium text-primary-dark transition hover:bg-primary/5">
                                    Simulasikan pembayaran lunas
                                </button>
                            </form>
                        </div>
                    @endif
                @endif
            </div>

            <div class="mt-6 rounded-2xl border border-border bg-surface p-5 text-sm">
                <h2 class="font-display text-xl text-primary-dark">Ringkasan pesanan</h2>

                <dl class="mt-3 space-y-1">
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Jumlah item</dt>
                        <dd>{{ $order->items->count() }} item</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Subtotal</dt>
                        <dd>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Ongkir</dt>
                        <dd>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</dd>
                    </div>
                    @if ($order->shipping_courier || $order->shipping_service)
                        <div class="flex justify-between gap-3">
                            <dt class="text-muted">Pengiriman</dt>
                            <dd>{{ $order->shipping_courier }} {{ $order->shipping_service }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-3 border-t border-border pt-2 font-semibold">
                        <dt>Total</dt>
                        <dd>Rp {{ number_format($order->total, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <a href="{{ route('orders.show', ['order' => $order->order_code]) }}"
                   class="mt-4 inline-flex text-sm font-medium text-primary hover:text-primary-dark">
                    Lihat detail pesanan &rarr;
                </a>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const countdown = document.querySelector('[data-countdown]');

    if (! countdown) {
        return;
    }

    const target = new Date(countdown.dataset.expiresAt).getTime();

    if (! Number.isFinite(target)) {
        return;
    }

    const tick = () => {
        const remaining = target - Date.now();

        if (remaining <= 0) {
            countdown.textContent = 'Waktu habis';
            return;
        }

        const totalSeconds = Math.floor(remaining / 1000);
        const hours = String(Math.floor(totalSeconds / 3600)).padStart(2, '0');
        const minutes = String(Math.floor((totalSeconds % 3600) / 60)).padStart(2, '0');
        const seconds = String(totalSeconds % 60).padStart(2, '0');

        countdown.textContent = `${hours}:${minutes}:${seconds}`;
        setTimeout(tick, 1000);
    };

    tick();
})();
</script>
@endpush

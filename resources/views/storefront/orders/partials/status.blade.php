<p class="mt-2 text-sm text-muted">
    {{ $order->status->label() }} · {{ $order->payment_method->label() }}
</p>

@if ($order->latestPayment)
    <p class="mt-1 text-xs text-muted">
        Pembayaran: {{ $order->latestPayment->status->label() }}
    </p>
@endif

@if ($order->status === \App\Enums\OrderStatus::MenungguPembayaran && auth()->id() === $order->user_id)
    <a href="{{ route('payments.show', ['order' => $order->order_code]) }}"
       class="mt-3 inline-flex rounded-full bg-primary px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-primary-dark">
        Bayar sekarang
    </a>
@endif

@if ($order->reservation_expires_at)
    <p class="mt-4 rounded-xl border border-border bg-surface px-4 py-3 text-sm">
        Bayar sebelum <strong>{{ $order->reservation_expires_at->format('d/m/Y H:i:s') }}</strong>.
        Setelah itu pesanan kedaluwarsa.
    </p>
@endif

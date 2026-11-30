<div class="rounded-2xl border border-border bg-surface p-5">
    <h2 class="font-display text-xl text-primary-dark">Ringkasan pesanan</h2>

    <ul class="mt-3 space-y-2 text-sm">
        @foreach ($items as $item)
            <li class="flex justify-between gap-3">
                <span>
                    {{ $item->variant->color->product->name }}
                    ({{ $item->variant->color->name }}, ukuran {{ $item->variant->size }}) x{{ $item->qty }}
                </span>
                <span>Rp {{ number_format($item->line_total, 0, ',', '.') }}</span>
            </li>
        @endforeach
    </ul>

    <div class="mt-4 space-y-1 border-t border-border pt-3 text-sm">
        <p class="flex justify-between">
            <span class="text-muted">Subtotal</span>
            <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
        </p>
        <p class="flex justify-between">
            <span class="text-muted">Ongkir</span>
            <span id="summary-shipping">Rp {{ number_format($shippingCost ?? 0, 0, ',', '.') }}</span>
        </p>
        <p class="flex justify-between font-semibold">
            <span>Total</span>
            <span id="summary-total">Rp {{ number_format($subtotal + ($shippingCost ?? 0), 0, ',', '.') }}</span>
        </p>
    </div>
</div>

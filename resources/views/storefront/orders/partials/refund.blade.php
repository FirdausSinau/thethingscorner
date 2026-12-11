@if ($order->refunds->isNotEmpty())
    <div class="mt-6 rounded-2xl border border-border bg-surface p-5 text-sm">
        <h2 class="font-display text-xl text-primary-dark">Refund</h2>

        <div class="mt-4 space-y-3">
            @foreach ($order->refunds as $refund)
                <div class="rounded-xl border border-border bg-bg px-4 py-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold">{{ $refund->typeLabel() }}</p>
                            <p class="text-xs text-muted">{{ $refund->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold">Rp {{ number_format($refund->amount, 0, ',', '.') }}</p>
                            <p class="text-xs text-muted">{{ $refund->statusLabel() }}</p>
                        </div>
                    </div>
                    <p class="mt-2 text-muted">{{ $refund->reason }}</p>
                    @if ($refund->notes)
                        <p class="mt-2 rounded-lg border border-border bg-surface px-3 py-2 text-xs text-muted">
                            Catatan admin: {{ $refund->notes }}
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif

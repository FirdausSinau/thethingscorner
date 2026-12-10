@php
    $shipment = $order->latestShipment;
@endphp

<div class="mt-6 rounded-2xl border border-border bg-surface p-5 text-sm">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <p class="font-semibold">Dikirim ke</p>
            <p class="mt-2">{{ $order->recipient }} · {{ $order->phone }}</p>
            <p class="text-muted">{{ $order->address }}</p>
            <p class="text-muted">{{ $order->city }} {{ $order->postal_code }}</p>
        </div>

        @if ($shipment)
            <span class="rounded-full border border-border bg-bg px-3 py-1 text-xs font-semibold text-muted">
                {{ $shipment->status->label() }}
            </span>
        @endif
    </div>

    @if ($shipment)
        <dl class="mt-4 grid gap-3 border-t border-border pt-3 sm:grid-cols-2">
            <div>
                <dt class="text-xs text-muted">Kurir</dt>
                <dd>{{ $shipment->courier }} {{ $shipment->service }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Nomor resi</dt>
                <dd class="break-all font-mono text-xs">{{ $shipment->tracking_number ?? 'Belum tersedia' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Dikirim</dt>
                <dd>{{ $shipment->shipped_at?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Diterima</dt>
                <dd>{{ $shipment->delivered_at?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>
            @if ($shipment->status === \App\Enums\ShipmentStatus::Lost)
                <div class="sm:col-span-2">
                    <dt class="text-xs text-muted">Catatan</dt>
                    <dd class="text-danger">Paket dinyatakan hilang. Silakan hubungi admin untuk refund.</dd>
                </div>
            @elseif ($shipment->status === \App\Enums\ShipmentStatus::Returned)
                <div class="sm:col-span-2">
                    <dt class="text-xs text-muted">Catatan</dt>
                    <dd>Paket dikembalikan ke toko. Refund akan diproses admin.</dd>
                </div>
            @elseif ($shipment->status === \App\Enums\ShipmentStatus::Exception)
                <div class="sm:col-span-2">
                    <dt class="text-xs text-muted">Catatan</dt>
                    <dd class="text-danger">{{ $shipment->exception_reason ?? 'Ada kendala pengiriman.' }}</dd>
                </div>
            @endif
        </dl>
    @endif
</div>

@php
    $shipment = $order->latestShipment;
    $isDikemas = $order->status === \App\Enums\OrderStatus::Dikemas;
    $canTrack = $shipment && ! $shipment->status->isFinal();
@endphp

<section class="mt-6 rounded-2xl border border-border bg-surface p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="font-display text-xl text-primary-dark">Pengiriman</h2>
            <p class="mt-1 text-sm text-muted">
                @if ($shipment)
                    {{ $shipment->courier }} {{ $shipment->service }}
                @else
                    Belum ada shipment.
                @endif
            </p>
        </div>

        @if ($shipment)
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border border-border bg-bg px-3 py-1 text-xs font-semibold text-muted">
                    {{ $shipment->status->label() }}
                </span>
                @if ($shipment->tracking_number)
                    <a href="{{ route('admin.shipments.label', $shipment) }}"
                       class="rounded-full border border-border px-3 py-1 text-xs font-semibold text-primary-dark hover:border-primary/30">
                        Cetak resi
                    </a>
                @endif
            </div>
        @endif
    </div>

    @if ($shipment)
        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs text-muted">Nomor resi</dt>
                <dd class="break-all font-mono text-xs">{{ $shipment->tracking_number ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Ongkir</dt>
                <dd>Rp {{ number_format($shipment->cost, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Berat</dt>
                <dd>{{ number_format($shipment->weight_grams, 0, ',', '.') }} gram</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Dikirim</dt>
                <dd>{{ $shipment->shipped_at?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Diterima</dt>
                <dd>{{ $shipment->delivered_at?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Hilang</dt>
                <dd>{{ $shipment->lost_at?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Kembali</dt>
                <dd>{{ $shipment->returned_at?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>
            @if ($shipment->exception_reason)
                <div class="sm:col-span-2">
                    <dt class="text-xs text-muted">Exception</dt>
                    <dd class="text-danger">{{ $shipment->exception_reason }}</dd>
                </div>
            @endif
        </dl>

        @if ($canTrack)
            <form method="POST" action="{{ route('admin.shipments.tracking', $shipment) }}"
                  class="mt-5 grid gap-3 border-t border-border pt-4 sm:grid-cols-[1fr_2fr_auto]">
                @csrf
                @method('PATCH')
                <div>
                    <label for="tracking_status" class="block text-xs font-medium text-muted">Status</label>
                    <select id="tracking_status" name="status" required
                            class="mt-1 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                        @foreach ([\App\Enums\ShipmentStatus::Pickup, \App\Enums\ShipmentStatus::InTransit, \App\Enums\ShipmentStatus::Delivered, \App\Enums\ShipmentStatus::Exception] as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tracking_description" class="block text-xs font-medium text-muted">Keterangan</label>
                    <input id="tracking_description" name="description" type="text" maxlength="255"
                           class="mt-1 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="min-h-10 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark">
                        Update
                    </button>
                </div>
            </form>

            <div class="mt-4 grid gap-3 border-t border-border pt-4 sm:grid-cols-2">
                <form method="POST" action="{{ route('admin.shipments.lost', $shipment) }}" class="rounded-xl border border-danger/20 bg-danger/5 p-3">
                    @csrf
                    <label for="lost_description" class="block text-xs font-semibold text-danger">Tandai hilang</label>
                    <input id="lost_description" name="description" required maxlength="255" placeholder="Keterangan dari kurir"
                           class="mt-2 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                    <button type="submit" class="mt-2 min-h-10 rounded-lg bg-danger px-4 py-2 text-sm font-semibold text-white">
                        LOST
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.shipments.returned', $shipment) }}" class="rounded-xl border border-border bg-bg p-3">
                    @csrf
                    <label for="returned_description" class="block text-xs font-semibold text-primary-dark">Tandai kembali</label>
                    <input id="returned_description" name="description" required maxlength="255" placeholder="Alasan paket kembali"
                           class="mt-2 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                    <button type="submit" class="mt-2 min-h-10 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white">
                        RETURNED
                    </button>
                </form>
            </div>
        @endif
    @elseif ($isDikemas)
        <form method="POST" action="{{ route('admin.orders.shipment.store', $order) }}"
              class="mt-5 grid gap-3 border-t border-border pt-4 sm:grid-cols-2">
            @csrf
            <div>
                <label for="courier" class="block text-xs font-medium text-muted">Kurir</label>
                <input id="courier" name="courier" required maxlength="30" value="{{ old('courier', $order->shipping_courier ?: 'JNE') }}"
                       class="mt-1 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
            </div>
            <div>
                <label for="service" class="block text-xs font-medium text-muted">Layanan</label>
                <input id="service" name="service" required maxlength="30" value="{{ old('service', $order->shipping_service ?: 'REG') }}"
                       class="mt-1 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
            </div>
            <div>
                <label for="weight_grams" class="block text-xs font-medium text-muted">Berat (gram)</label>
                <input id="weight_grams" name="weight_grams" type="number" min="1" placeholder="Otomatis"
                       class="mt-1 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
            </div>
            <div>
                <label for="cost" class="block text-xs font-medium text-muted">Ongkir</label>
                <input id="cost" name="cost" type="number" min="0" value="{{ old('cost', $order->shipping_cost) }}"
                       class="mt-1 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
            </div>
            <div>
                <label for="tracking_number" class="block text-xs font-medium text-muted">Nomor resi (opsional)</label>
                <input id="tracking_number" name="tracking_number" maxlength="100" value="{{ old('tracking_number') }}"
                       class="mt-1 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
            </div>
            <div>
                <label for="provider_reference" class="block text-xs font-medium text-muted">Referensi provider (opsional)</label>
                <input id="provider_reference" name="provider_reference" maxlength="150" value="{{ old('provider_reference') }}"
                       class="mt-1 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="min-h-11 rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-dark">
                    Buat shipment
                </button>
            </div>
        </form>
    @else
        <p class="mt-4 text-sm text-muted">Shipment bisa dibuat saat pesanan berstatus DIKEMAS.</p>
    @endif
</section>

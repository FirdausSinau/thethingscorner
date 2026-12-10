<fieldset>
    <legend class="font-display text-xl text-primary-dark">Pengiriman</legend>

    @if (empty($shippingRates))
        <p class="mt-3 text-sm text-muted">
            Isi alamat, lalu tekan <strong>Cek ongkir</strong> untuk melihat pilihan kurir.
        </p>
    @else
        <div class="mt-4 space-y-2">
            @foreach ($shippingRates as $rate)
                @php $option = $rate['courier'].'|'.$rate['service']; @endphp
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border bg-surface p-3 text-sm">
                    <input type="radio" name="shipping_option" value="{{ $option }}" required
                           @checked(old('shipping_option') === $option)>
                    <span class="flex-1">
                        <span class="block font-medium text-ink">
                            {{ $rate['courier'] }} {{ $rate['service'] }}
                            @if (! empty($rate['is_fallback']))
                                <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-medium text-amber-800">Fallback</span>
                            @endif
                        </span>
                        <span class="mt-0.5 block text-xs text-muted">
                            {{ $rate['description'] }} · {{ $rate['estimated_days'] }}
                        </span>
                    </span>
                    <span class="font-semibold text-ink">Rp {{ number_format($rate['cost'], 0, ',', '.') }}</span>
                </label>
            @endforeach
        </div>
    @endif

    @error('shipping')
        <p class="mt-2 text-sm text-danger">{{ $message }}</p>
    @enderror
</fieldset>

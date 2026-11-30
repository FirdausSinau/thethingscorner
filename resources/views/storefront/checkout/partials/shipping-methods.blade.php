@php
    $weightLabel = number_format($weightGrams / 1000, 2, ',', '.').' kg';
@endphp

<fieldset data-shipping
          data-rates-url="{{ route('checkout.shipping-rates') }}"
          data-subtotal="{{ $subtotal }}">
    <legend class="font-display text-xl text-primary-dark">Pengiriman</legend>
    <p class="mt-1 text-sm text-muted">
        Ongkir dihitung dari kota dan kode pos tujuan. Berat total {{ $weightLabel }}.
    </p>

    <input type="hidden" name="shipping_courier" id="shipping_courier" value="{{ $selectedCourier }}">
    <input type="hidden" name="shipping_service" id="shipping_service" value="{{ $selectedService }}">

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <button type="button" data-check-shipping
                class="rounded-full border border-primary/30 px-4 py-2 text-sm font-medium text-primary-dark transition hover:bg-primary/5">
            Cek ongkir
        </button>
        <span data-shipping-status class="text-sm text-muted">
            @if ($shippingRates === [])
                Isi kota dan kode pos, lalu klik Cek ongkir.
            @else
                Pilih salah satu layanan pengiriman.
            @endif
        </span>
    </div>

    @error('shipping_courier')
        <p class="mt-2 text-sm text-danger">{{ $message }}</p>
    @enderror
    @error('shipping_service')
        <p class="mt-2 text-sm text-danger">{{ $message }}</p>
    @enderror

    <div data-shipping-options class="mt-4 space-y-2">
        @foreach ($shippingRates as $rate)
            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border bg-surface px-4 py-3 text-sm transition hover:border-primary/30">
                <input type="radio" name="shipping_rate"
                       value="{{ $rate->courier }}|{{ $rate->service }}"
                       data-courier="{{ $rate->courier }}"
                       data-service="{{ $rate->service }}"
                       data-cost="{{ $rate->cost }}"
                       class="mt-1"
                       @checked(
                           strcasecmp($rate->courier, (string) $selectedCourier) === 0
                           && strcasecmp($rate->service, (string) $selectedService) === 0
                       )>

                <span class="flex-1">
                    <span class="flex flex-wrap justify-between gap-2">
                        <span class="font-medium">{{ $rate->courier }} {{ $rate->service }}</span>
                        <span class="font-semibold">Rp {{ number_format($rate->cost, 0, ',', '.') }}</span>
                    </span>
                    <span class="mt-1 block text-xs text-muted">
                        {{ $rate->description }} &middot; {{ $rate->estimatedDays }}
                        @if ($rate->isFallback)
                            &middot; tarif cadangan
                        @endif
                    </span>
                </span>
            </label>
        @endforeach
    </div>
</fieldset>

@push('scripts')
<script>
(() => {
    const root = document.querySelector('[data-shipping]');

    if (! root) {
        return;
    }

    const cityInput = document.getElementById('city');
    const postalInput = document.getElementById('postal_code');
    const button = root.querySelector('[data-check-shipping]');
    const status = root.querySelector('[data-shipping-status]');
    const options = root.querySelector('[data-shipping-options]');
    const hiddenCourier = document.getElementById('shipping_courier');
    const hiddenService = document.getElementById('shipping_service');
    const summaryShipping = document.getElementById('summary-shipping');
    const summaryTotal = document.getElementById('summary-total');
    const subtotal = Number(root.dataset.subtotal || 0);

    const rupiah = (value) => 'Rp ' + Number(value).toLocaleString('id-ID');

    const updateSummary = (cost) => {
        summaryShipping.textContent = rupiah(cost);
        summaryTotal.textContent = rupiah(subtotal + Number(cost));
    };

    const selectRate = (input) => {
        hiddenCourier.value = input.dataset.courier;
        hiddenService.value = input.dataset.service;
        updateSummary(input.dataset.cost);
    };

    const resetOptions = (message) => {
        options.replaceChildren();
        hiddenCourier.value = '';
        hiddenService.value = '';
        updateSummary(0);

        const empty = document.createElement('p');
        empty.className = 'rounded-xl border border-dashed border-border px-4 py-3 text-sm text-muted';
        empty.textContent = message;
        options.append(empty);
    };

    const renderRates = (rates) => {
        options.replaceChildren();

        if (! Array.isArray(rates) || rates.length === 0) {
            resetOptions('Tidak ada layanan pengiriman untuk alamat ini.');
            return;
        }

        rates.forEach((rate) => {
            const label = document.createElement('label');
            label.className = 'flex cursor-pointer items-start gap-3 rounded-xl border border-border bg-surface px-4 py-3 text-sm transition hover:border-primary/30';

            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'shipping_rate';
            radio.className = 'mt-1';
            radio.dataset.courier = rate.courier;
            radio.dataset.service = rate.service;
            radio.dataset.cost = rate.cost;

            const body = document.createElement('span');
            body.className = 'flex-1';

            const head = document.createElement('span');
            head.className = 'flex flex-wrap justify-between gap-2';

            const name = document.createElement('span');
            name.className = 'font-medium';
            name.textContent = `${rate.courier} ${rate.service}`;

            const cost = document.createElement('span');
            cost.className = 'font-semibold';
            cost.textContent = rupiah(rate.cost);

            head.append(name, cost);

            const meta = document.createElement('span');
            meta.className = 'mt-1 block text-xs text-muted';
            meta.textContent = `${rate.description} · ${rate.estimated_days}` + (rate.is_fallback ? ' · tarif cadangan' : '');

            body.append(head, meta);
            label.append(radio, body);
            options.append(label);
        });

        const first = options.querySelector('input[name="shipping_rate"]');

        if (first) {
            first.checked = true;
            selectRate(first);
        }
    };

    const checkRates = async () => {
        const city = cityInput.value.trim();
        const postalCode = postalInput.value.trim();

        if (city === '' || postalCode === '') {
            resetOptions('Isi kota dan kode pos terlebih dahulu.');
            return;
        }

        button.disabled = true;
        status.textContent = 'Menghitung ongkir...';

        const url = new URL(root.dataset.ratesUrl, window.location.origin);
        url.searchParams.set('city', city);
        url.searchParams.set('postal_code', postalCode);

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const data = await response.json().catch(() => ({}));

            if (! response.ok) {
                const message = data.errors
                    ? Object.values(data.errors).flat()[0]
                    : (data.message || 'Ongkir gagal dihitung.');

                resetOptions(message);
                status.textContent = message;
                return;
            }

            renderRates(data.rates);
            status.textContent = 'Pilih layanan pengiriman yang diinginkan.';
        } catch (error) {
            resetOptions('Ongkir gagal dihitung. Periksa koneksi lalu coba lagi.');
            status.textContent = 'Ongkir gagal dihitung.';
        } finally {
            button.disabled = false;
        }
    };

    button.addEventListener('click', checkRates);

    [cityInput, postalInput].forEach((input) => {
        input.addEventListener('input', () => {
            const checked = options.querySelector('input[name="shipping_rate"]:checked');

            if (checked) {
                resetOptions('Alamat berubah. Klik Cek ongkir untuk menghitung ulang.');
                status.textContent = 'Alamat berubah. Klik Cek ongkir untuk menghitung ulang.';
            }
        });
    });

    options.addEventListener('change', (event) => {
        if (event.target.matches('input[name="shipping_rate"]')) {
            selectRate(event.target);
        }
    });

    const initial = options.querySelector('input[name="shipping_rate"]:checked')
        ?? options.querySelector('input[name="shipping_rate"]');

    if (initial) {
        initial.checked = true;
        selectRate(initial);
    } else {
        updateSummary(0);
    }
})();
</script>
@endpush

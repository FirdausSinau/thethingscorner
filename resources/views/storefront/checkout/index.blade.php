@extends('layouts.storefront')

@section('title', 'Checkout · Thethingscorner')

@section('content')
    <section class="mx-auto w-full max-w-4xl px-5 py-10 md:px-8">
        <h1 class="font-display text-3xl text-primary-dark">Checkout</h1>

        @error('cart')
            <div class="mt-6 rounded-xl border border-danger/20 bg-danger/5 px-4 py-3 text-sm text-danger">
                <p>{{ $message }}</p>
                <a href="{{ route('cart.index') }}" class="font-semibold underline">Kembali ke keranjang</a>
            </div>
        @enderror

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-8 space-y-8">
            @csrf

            @include('storefront.checkout.partials.address-form', [
                'checkoutAddress' => $checkoutAddress,
                'defaultAddress' => $defaultAddress,
                'isGuest' => $isGuest,
            ])

            @include('storefront.checkout.partials.shipping-rates', ['shippingRates' => $shippingRates])

            @include('storefront.checkout.partials.payment-methods', ['paymentMethods' => $paymentMethods])

            @include('storefront.checkout.partials.summary', ['items' => $items, 'subtotal' => $subtotal])

            @if (! empty($shippingRates))
                <div class="space-y-3 rounded-2xl border border-border bg-surface p-5 text-sm">
                    <label class="flex items-start gap-2">
                        <input type="checkbox" name="accepted_privacy" value="1" required
                               @checked(old('accepted_privacy')) class="mt-0.5 h-4 w-4 rounded border-border">
                        <span>
                            Saya sudah membaca
                            <a href="{{ route('legal.privacy') }}" target="_blank" class="font-semibold text-primary underline">kebijakan privasi</a>
                            versi {{ config('privacy.version') }}.
                        </span>
                    </label>
                    @error('accepted_privacy')
                        <p class="text-sm text-danger">{{ $message }}</p>
                    @enderror

                    <label class="flex items-start gap-2">
                        <input type="checkbox" name="accepted_terms" value="1" required
                               @checked(old('accepted_terms')) class="mt-0.5 h-4 w-4 rounded border-border">
                        <span>
                            Saya menyetujui
                            <a href="{{ route('legal.terms') }}" target="_blank" class="font-semibold text-primary underline">syarat dan ketentuan</a>
                            termasuk kebijakan refund.
                        </span>
                    </label>
                    @error('accepted_terms')
                        <p class="text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" name="action" value="rates"
                        class="min-h-11 rounded-xl border border-border bg-surface px-5 py-3 text-sm font-semibold text-primary-dark transition hover:border-primary/40">
                    Cek ongkir
                </button>

                @if (! empty($shippingRates))
                    <button type="submit" name="action" value="place"
                            class="min-h-11 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white transition hover:bg-primary-dark">
                        Buat pesanan
                    </button>
                @else
                    <p class="text-sm text-muted">Hitung ongkir dulu sebelum membuat pesanan.</p>
                @endif
            </div>
        </form>
    </section>
@endsection

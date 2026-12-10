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

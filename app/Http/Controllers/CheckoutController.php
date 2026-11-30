<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\Shipping\ShippingRate;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function index(Request $request, CartService $cart, ShippingService $shipping)
    {
        $user = $request->user();
        $summary = $cart->summary($user);

        if ($summary['items']->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Keranjang masih kosong.');
        }

        $defaultAddress = $user->addresses()->where('is_default', true)->first();
        $weight = $shipping->weightForItems($summary['items']);

        $city = (string) $request->old('city', $defaultAddress?->city ?? '');
        $postalCode = (string) $request->old('postal_code', $defaultAddress?->postal_code ?? '');

        $shippingRates = ($city !== '' && $postalCode !== '')
            ? $shipping->rates($weight, $city, $postalCode)
            : [];

        $selectedCourier = $request->old('shipping_courier');
        $selectedService = $request->old('shipping_service');

        $selectedRate = collect($shippingRates)->first(
            fn (ShippingRate $rate): bool => strcasecmp($rate->courier, (string) $selectedCourier) === 0
                && strcasecmp($rate->service, (string) $selectedService) === 0
        );

        // Kunjungan pertama: pilih tarif pertama supaya ringkasan dan form tetap
        // bisa dikirim meskipun JavaScript belum jalan.
        if (! $selectedRate && $selectedCourier === null && $selectedService === null) {
            $selectedRate = $shippingRates[0] ?? null;
            $selectedCourier = $selectedRate?->courier;
            $selectedService = $selectedRate?->service;
        }

        return view('storefront.checkout.index', [
            'items' => $summary['items'],
            'subtotal' => $summary['subtotal'],
            'count' => $summary['count'],
            'defaultAddress' => $defaultAddress,
            'paymentMethods' => PaymentMethod::cases(),
            'shippingRates' => $shippingRates,
            'weightGrams' => $weight,
            'selectedCourier' => $selectedCourier,
            'selectedService' => $selectedService,
            'shippingCost' => $selectedRate?->cost ?? 0,
        ]);
    }

    public function store(Request $request, CheckoutService $checkout, CartService $cart, ShippingService $shipping)
    {
        $user = $request->user();
        $summary = $cart->summary($user);

        if ($summary['items']->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Keranjang masih kosong.');
        }

        $data = $request->validate([
            'recipient' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:10'],
            'detail' => ['required', 'string', 'max:500'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'shipping_courier' => ['required', 'string', 'max:50'],
            'shipping_service' => ['required', 'string', 'max:50'],
        ]);

        // Ongkir selalu dihitung ulang di server. Harga dari form tidak dipercaya.
        $rates = $shipping->rates(
            $shipping->weightForItems($summary['items']),
            $data['city'],
            $data['postal_code'],
        );

        $rate = collect($rates)->first(
            fn (ShippingRate $item): bool => strcasecmp($item->courier, $data['shipping_courier']) === 0
                && strcasecmp($item->service, $data['shipping_service']) === 0
        );

        if (! $rate) {
            throw ValidationException::withMessages([
                'shipping_courier' => 'Layanan pengiriman tidak tersedia untuk alamat ini. Silakan cek ongkir ulang.',
            ]);
        }

        $order = DB::transaction(function () use ($user, $data, $checkout, $rate) {
            $fields = collect($data)->except(['payment_method', 'shipping_courier', 'shipping_service'])->all();
            $address = $user->addresses()->where('is_default', true)->first();

            if ($address) {
                $address->update($fields);
            } else {
                $address = $user->addresses()->create($fields + ['is_default' => true]);
            }

            return $checkout->placeOrder(
                $user,
                $address,
                PaymentMethod::from($data['payment_method']),
                $rate->cost,
                $rate->courier,
                $rate->service,
            );
        });

        return redirect()
            ->route('orders.index')
            ->with('status', 'Pesanan berhasil dibuat. Lanjutkan pembayaran dari halaman Pesanan saya.');
    }
}

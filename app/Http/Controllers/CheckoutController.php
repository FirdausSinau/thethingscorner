<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Models\Order;
use App\Models\PrivacyConsent;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\ConsentService;
use App\Services\PaymentService;
use App\Services\ShippingService;
use App\Support\GuestCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function index(Request $request, CartService $cart)
    {
        $this->ensureNotAdmin($request);

        $summary = $this->summary($request, $cart);

        if ($summary['items']->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Keranjang masih kosong.');
        }

        return view('storefront.checkout.index', [
            'items' => $summary['items'],
            'subtotal' => $summary['subtotal'],
            'count' => $summary['count'],
            'defaultAddress' => $request->user()?->addresses()->where('is_default', true)->first(),
            'checkoutAddress' => $this->checkoutAddress($request),
            'shippingRates' => (array) $request->session()->get('checkout_rates', []),
            'paymentMethods' => PaymentMethod::cases(),
            'isGuest' => ! $request->user(),
        ]);
    }

    public function store(Request $request, CheckoutService $checkout, CartService $cart, ShippingService $shipping, PaymentService $payments, ConsentService $consents)
    {
        $this->ensureNotAdmin($request);

        $summary = $this->summary($request, $cart);

        if ($summary['items']->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Keranjang masih kosong.');
        }

        $action = (string) $request->input('action', 'place');

        $data = $request->validate([
            'action' => ['nullable', Rule::in(['rates', 'place'])],
            'recipient' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:10'],
            'detail' => ['required', 'string', 'max:500'],
            'guest_email' => [$request->user() ? 'nullable' : 'required', 'email', 'max:150'],
            'payment_method' => [$action === 'place' ? 'required' : 'nullable', Rule::enum(PaymentMethod::class)],
            'shipping_option' => [$action === 'place' ? 'required' : 'nullable', 'string', 'max:100'],
            'accepted_privacy' => [$action === 'place' ? 'accepted' : 'nullable'],
            'accepted_terms' => [$action === 'place' ? 'accepted' : 'nullable'],
        ]);

        $address = $this->addressFromData($data);

        if ($action === 'rates') {
            $rates = $shipping->rates(
                weightGrams: $shipping->weightForItems($summary['items']),
                city: $address['city'],
                postalCode: $address['postal_code'],
            );

            $request->session()->put('checkout_address', $address + [
                'guest_email' => $data['guest_email'] ?? null,
            ]);
            $request->session()->put('checkout_rates', array_map(
                fn ($rate): array => $rate->toArray(),
                $rates,
            ));

            return redirect()
                ->route('checkout.index')
                ->with('status', 'Ongkir dihitung. Pilih kurir lalu buat pesanan.');
        }

        $rates = (array) $request->session()->get('checkout_rates', []);
        [$courier, $service] = array_pad(explode('|', (string) $data['shipping_option'], 2), 2, '');
        $selected = $this->findRate(
            rates: $rates,
            courier: $courier,
            service: $service,
        );

        if (! $selected) {
            throw ValidationException::withMessages([
                'shipping' => 'Pilih kurir yang sudah dihitung ongkirnya.',
            ]);
        }

        $paymentMethod = PaymentMethod::from($data['payment_method']);
        $user = $request->user();

        if ($user) {
            $order = DB::transaction(function () use ($user, $data, $checkout, $paymentMethod, $selected): Order {
                $fields = $this->addressFields($data);
                $default = $user->addresses()->where('is_default', true)->first();

                if ($default) {
                    $default->update($fields);
                    $addressModel = $default;
                } else {
                    $addressModel = $user->addresses()->create($fields + ['is_default' => true]);
                }

                return $checkout->placeOrder(
                    user: $user,
                    address: $addressModel,
                    paymentMethod: $paymentMethod,
                    shippingCost: (int) $selected['cost'],
                    shippingCourier: $selected['courier'],
                    shippingService: $selected['service'],
                );
            });

            $payments->createForOrder($order, $paymentMethod);

            $consents->record($request, [
                PrivacyConsent::TYPE_PRIVACY_POLICY,
                PrivacyConsent::TYPE_TERMS,
            ], $user);

            $this->clearCheckoutSession($request);

            return redirect()
                ->route('orders.payment', ['order' => $order])
                ->with('status', "Pesanan {$order->order_code} berhasil dibuat. Lanjutkan pembayaran.");
        }

        $result = $checkout->placeGuestOrder(
            sessionId: GuestCart::id($request),
            customer: [
                'guest_name' => $address['recipient'],
                'guest_email' => $data['guest_email'],
                'guest_phone' => $address['phone'],
                'recipient' => $address['recipient'],
                'phone' => $address['phone'],
                'address' => $address['address'],
                'city' => $address['city'],
                'postal_code' => $address['postal_code'],
            ],
            paymentMethod: $paymentMethod,
            shippingCost: (int) $selected['cost'],
            shippingCourier: $selected['courier'],
            shippingService: $selected['service'],
        );

        $payments->createForOrder($result['order'], $paymentMethod);

        $consents->record($request, [
            PrivacyConsent::TYPE_PRIVACY_POLICY,
            PrivacyConsent::TYPE_TERMS,
        ], null, (string) $data['guest_email']);

        $this->clearCheckoutSession($request);

        return redirect()->route('orders.payment', [
            'order' => $result['order'],
            'token' => $result['token'],
        ]);
    }

    /**
     * @return array{items:mixed,subtotal:int,count:int}
     */
    private function summary(Request $request, CartService $cart): array
    {
        $user = $request->user();

        return $user
            ? $cart->summary($user)
            : $cart->guestSummary(GuestCart::id($request));
    }

    /**
     * @return array<string, string|null>
     */
    private function checkoutAddress(Request $request): array
    {
        $sessionAddress = (array) $request->session()->get('checkout_address', []);

        if ($sessionAddress !== []) {
            return $sessionAddress;
        }

        $default = $request->user()?->addresses()->where('is_default', true)->first();

        if (! $default) {
            return [];
        }

        return $this->addressFieldsFromModel($default);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string|null>
     */
    private function addressFromData(array $data): array
    {
        $address = [
            'recipient' => $data['recipient'],
            'phone' => $data['phone'],
            'province' => $data['province'],
            'city' => $data['city'],
            'district' => $data['district'],
            'postal_code' => $data['postal_code'],
            'detail' => $data['detail'],
        ];

        $address['address'] = trim(implode(', ', array_filter([
            $data['detail'],
            $data['district'],
            $data['city'],
            $data['province'],
            $data['postal_code'],
        ])));

        return $address;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function addressFields(array $data): array
    {
        return [
            'label' => 'Rumah',
            'recipient' => $data['recipient'],
            'phone' => $data['phone'],
            'province' => $data['province'],
            'city' => $data['city'],
            'district' => $data['district'],
            'postal_code' => $data['postal_code'],
            'detail' => $data['detail'],
            'is_default' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function addressFieldsFromModel(Address $address): array
    {
        return [
            'recipient' => $address->recipient,
            'phone' => $address->phone,
            'province' => $address->province,
            'city' => $address->city,
            'district' => $address->district,
            'postal_code' => $address->postal_code,
            'detail' => $address->detail,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rates
     * @return array<string, mixed>|null
     */
    private function findRate(array $rates, string $courier, string $service): ?array
    {
        foreach ($rates as $rate) {
            if (strcasecmp((string) $rate['courier'], $courier) === 0
                && strcasecmp((string) $rate['service'], $service) === 0) {
                return $rate;
            }
        }

        return null;
    }

    private function clearCheckoutSession(Request $request): void
    {
        $request->session()->forget(['checkout_address', 'checkout_rates']);
    }

    private function ensureNotAdmin(Request $request): void
    {
        abort_if($request->user()?->isAdmin(), 403);
    }
}

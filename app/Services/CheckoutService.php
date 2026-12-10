<?php

namespace App\Services;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private StockService $stock) {}

    public function placeOrder(
        User $user,
        Address $address,
        PaymentMethod $paymentMethod,
        int $shippingCost = 0,
        ?string $shippingCourier = null,
        ?string $shippingService = null,
    ): Order {
        if (! $user->isBuyer()) {
            throw new AuthorizationException('Akun admin tidak bisa berbelanja.');
        }

        abort_unless($address->user_id === $user->id, 404);

        if ($shippingCost < 0) {
            throw ValidationException::withMessages([
                'shipping_cost' => 'Ongkir tidak boleh negatif.',
            ]);
        }

        return DB::transaction(function () use ($user, $address, $paymentMethod, $shippingCost, $shippingCourier, $shippingService): Order {
            $cartItems = CartItem::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->get();

            $order = $this->createOrderFromItems(
                cartItems: $cartItems,
                orderData: [
                    'user_id' => $user->id,
                    'customer_email' => $user->email,
                    'customer_phone' => $address->phone,
                    'recipient' => $address->recipient,
                    'phone' => $address->phone,
                    'address' => $this->addressSnapshot($address),
                    'city' => $address->city,
                    'postal_code' => $address->postal_code,
                ],
                paymentMethod: $paymentMethod,
                shippingCost: $shippingCost,
                shippingCourier: $shippingCourier,
                shippingService: $shippingService,
            );

            CartItem::query()->where('user_id', $user->id)->delete();

            return $order;
        }, 3);
    }

    /**
     * @param  array{guest_name:string,guest_email:string,guest_phone:string,recipient:string,phone:string,address:string,city:string,postal_code:string}  $customer
     * @return array{order:Order,token:string}
     */
    public function placeGuestOrder(
        string $sessionId,
        array $customer,
        PaymentMethod $paymentMethod,
        int $shippingCost = 0,
        ?string $shippingCourier = null,
        ?string $shippingService = null,
    ): array {
        if ($shippingCost < 0) {
            throw ValidationException::withMessages([
                'shipping_cost' => 'Ongkir tidak boleh negatif.',
            ]);
        }

        return DB::transaction(function () use ($sessionId, $customer, $paymentMethod, $shippingCost, $shippingCourier, $shippingService): array {
            $cartItems = CartItem::query()
                ->whereNull('user_id')
                ->where('session_id', $sessionId)
                ->lockForUpdate()
                ->get();

            $token = Str::random(48);

            $order = $this->createOrderFromItems(
                cartItems: $cartItems,
                orderData: [
                    'user_id' => null,
                    'guest_name' => $customer['guest_name'],
                    'guest_email' => $customer['guest_email'],
                    'guest_phone' => $customer['guest_phone'],
                    'guest_access_token_hash' => hash('sha256', $token),
                    'customer_email' => $customer['guest_email'],
                    'customer_phone' => $customer['guest_phone'],
                    'recipient' => $customer['recipient'],
                    'phone' => $customer['phone'],
                    'address' => $customer['address'],
                    'city' => $customer['city'],
                    'postal_code' => $customer['postal_code'],
                ],
                paymentMethod: $paymentMethod,
                shippingCost: $shippingCost,
                shippingCourier: $shippingCourier,
                shippingService: $shippingService,
            );

            CartItem::query()
                ->whereNull('user_id')
                ->where('session_id', $sessionId)
                ->delete();

            return ['order' => $order, 'token' => $token];
        }, 3);
    }

    /**
     * @param  Collection<int, CartItem>  $cartItems
     * @param  array<string, mixed>  $orderData
     */
    private function createOrderFromItems(
        Collection $cartItems,
        array $orderData,
        PaymentMethod $paymentMethod,
        int $shippingCost,
        ?string $shippingCourier,
        ?string $shippingService,
    ): Order {
        if ($cartItems->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Keranjang masih kosong.']);
        }

        // Kunci varian (urut id supaya tidak deadlock), relasi dimuat sekaligus.
        $variants = ProductVariant::query()
            ->with('color.product')
            ->whereIn('id', $cartItems->pluck('variant_id')->unique())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $variants->load('color.product');

        $subtotal = 0;
        $lines = [];

        foreach ($cartItems as $item) {
            $variant = $variants->get($item->variant_id);
            $product = $variant?->color?->product;

            if (! $variant || ! $product) {
                throw ValidationException::withMessages([
                    'cart' => 'Ada varian yang sudah tidak tersedia.',
                ]);
            }

            if (! $product->is_active) {
                throw ValidationException::withMessages([
                    'cart' => "Produk {$product->name} sudah tidak dijual.",
                ]);
            }

            if ($variant->color->product->is_preorder) {
                throw ValidationException::withMessages([
                    'cart' => "Produk {$variant->color->product->name} dipesan lewat pengajuan PO. Hapus dari keranjang untuk melanjutkan.",
                ]);
            }

            if ($item->qty > $variant->stock_available) {
                throw ValidationException::withMessages([
                    'cart' => "Stok {$product->name} ukuran {$variant->size} tidak cukup.",
                ]);
            }

            $unitPrice = $variant->effective_price;
            $lineSubtotal = $unitPrice * $item->qty;
            $subtotal += $lineSubtotal;

            $lines[] = [
                'variant' => $variant,
                'product' => $product,
                'qty' => $item->qty,
                'unit_price' => $unitPrice,
                'subtotal' => $lineSubtotal,
            ];
        }

        $order = Order::create($orderData + [
            'order_code' => $this->makeOrderCode(),
            'channel' => OrderChannel::Web,
            'status' => OrderStatus::MenungguPembayaran,
            'payment_method' => $paymentMethod,
            'subtotal' => $subtotal,
            'shipping_cost' => $shippingCost,
            'shipping_courier' => $shippingCourier,
            'shipping_service' => $shippingService,
            'total' => $subtotal + $shippingCost,
        ]);

        $expiresAt = now()->addSeconds($paymentMethod->reservationSeconds());

        foreach ($lines as $line) {
            /** @var ProductVariant $variant */
            $variant = $line['variant'];

            OrderItem::create([
                'order_id' => $order->id,
                'variant_id' => $variant->id,
                'product_name' => $line['product']->name,
                'sku' => $variant->sku,
                'color' => $variant->color->name,
                'size' => $variant->size,
                'price' => $line['unit_price'],
                'qty' => $line['qty'],
                'subtotal' => $line['subtotal'],
            ]);

            StockReservation::create([
                'order_id' => $order->id,
                'variant_id' => $variant->id,
                'qty' => $line['qty'],
                'expires_at' => $expiresAt,
                'status' => ReservationStatus::Active,
            ]);

            $this->stock->reserve(
                order: $order,
                variant: $variant,
                qty: $line['qty'],
                source: StockMovement::SOURCE_WEB,
                idempotencyKey: "order:{$order->id}:variant:{$variant->id}:reserve",
            );
        }

        return $order->load(['items', 'reservations']);
    }

    private function makeOrderCode(): string
    {
        do {
            $code = 'TTC-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::query()->where('order_code', $code)->exists());

        return $code;
    }

    private function addressSnapshot(Address $address): string
    {
        return trim(implode(', ', array_filter([
            $address->detail,
            $address->district,
            $address->city,
            $address->province,
            $address->postal_code,
        ])));
    }
}

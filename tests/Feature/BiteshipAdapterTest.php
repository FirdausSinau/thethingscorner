<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product\ProductVariant;
use App\Models\Shipment;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use App\Services\ShippingService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BiteshipAdapterTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private ProductVariant $variant;

    private Address $address;

    private User $admin;

    private string $signatureSecret = 'biteship-webhook-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.shipping.driver' => 'biteship',
            'services.shipping.biteship.api_key' => 'biteship_test_key',
            'services.shipping.biteship.origin_area_id' => 'IDNP6IDNC148IDND836IDZ40132',
            'services.shipping.biteship.webhook_signature_secret' => $this->signatureSecret,
            'shipping.biteship.origin_address' => 'Jl. Gudang No. 1',
            'shipping.biteship.origin_phone' => '081200000000',
        ]);

        $this->seed(CatalogSeeder::class);

        $this->buyer = User::factory()->create();
        $this->variant = ProductVariant::query()->where('stock', '>', 3)->firstOrFail();
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

        $this->address = Address::create([
            'user_id' => $this->buyer->id,
            'label' => 'Rumah',
            'recipient' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'postal_code' => '40132',
            'detail' => 'Jl. Contoh No. 1',
            'is_default' => true,
        ]);
    }

    private function packedOrder(): Order
    {
        app(CartService::class)->add($this->buyer, $this->variant, 1);

        $order = app(CheckoutService::class)->placeOrder(
            $this->buyer,
            $this->address,
            PaymentMethod::ManualTransfer,
        );

        $payments = app(PaymentService::class);
        $payments->markPaid($payments->createForOrder($order, PaymentMethod::ManualTransfer));

        app(OrderStatusService::class)->change($order->fresh(), OrderStatus::Dikemas, $this->admin);

        return $order->fresh();
    }

    public function test_biteship_rates_are_mapped_to_shipping_rates(): void
    {
        Http::fake([
            'https://api.biteship.com/v1/rates/couriers' => Http::response([
                'success' => true,
                'pricing' => [
                    [
                        'courier_code' => 'jne',
                        'courier_service_code' => 'reg',
                        'courier_service_name' => 'Reguler',
                        'price' => 12000,
                        'duration' => '2 - 3 days',
                    ],
                    [
                        'courier_code' => 'sicepat',
                        'courier_service_code' => 'best',
                        'courier_service_name' => 'Besok Sampai',
                        'price' => 20000,
                        'duration' => '1 days',
                    ],
                ],
            ], 200),
        ]);

        $rates = app(ShippingService::class)->rates(1200, 'Bandung', '40132');

        $this->assertCount(2, $rates);
        $this->assertSame('jne', $rates[0]->courier);
        $this->assertSame('reg', $rates[0]->service);
        $this->assertSame(12000, $rates[0]->cost);
        $this->assertFalse($rates[0]->isFallback);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.biteship.com/v1/rates/couriers'
                && $request['origin_area_id'] === 'IDNP6IDNC148IDND836IDZ40132'
                && $request['destination_postal_code'] === 40132
                && $request->hasHeader('Authorization');
        });
    }

    public function test_biteship_creates_shipment_with_waybill(): void
    {
        Http::fake([
            'https://api.biteship.com/v1/orders' => Http::response([
                'success' => true,
                'id' => 'biteship-order-1',
                'status' => 'confirmed',
                'courier' => [
                    'waybill_id' => 'JNE-WAYBILL-1',
                ],
            ], 200),
        ]);

        $order = $this->packedOrder();

        $shipment = app(ShippingService::class)->createForOrder(
            $order,
            'JNE',
            'REG',
            1200,
            12000,
        );

        $this->assertSame('biteship', $shipment->provider);
        $this->assertSame('biteship-order-1', $shipment->provider_reference);
        $this->assertSame('JNE-WAYBILL-1', $shipment->tracking_number);
        $this->assertSame(ShipmentStatus::Pending, $shipment->status);

        Http::assertSent(function ($request) use ($order): bool {
            return $request->url() === 'https://api.biteship.com/v1/orders'
                && $request['reference_id'] === $order->order_code
                && $request['courier_company'] === 'jne'
                && $request['courier_type'] === 'reg'
                && $request['destination_postal_code'] === 40132;
        });
    }

    public function test_valid_biteship_webhook_updates_tracking_and_is_deduplicated(): void
    {
        $order = $this->packedOrder();

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'provider' => 'biteship',
            'courier' => 'JNE',
            'service' => 'REG',
            'provider_reference' => 'biteship-order-1',
            'tracking_number' => 'JNE-WAYBILL-1',
            'cost' => 12000,
            'weight_grams' => 1200,
            'status' => ShipmentStatus::Pending,
        ]);

        $payload = [
            'event' => 'order.status',
            'order_id' => 'biteship-order-1',
            'courier_waybill_id' => 'JNE-WAYBILL-1',
            'courier_company' => 'JNE',
            'courier_type' => 'REG',
            'status' => 'picked',
        ];

        $this->postJson(route('webhooks.shipping', ['provider' => 'biteship']), $payload, [
            'X-Biteship-Signature' => $this->signatureSecret,
        ])
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'shipment_status' => 'PICKUP',
                'order_status' => 'DIKIRIM',
            ]);

        $this->assertSame(ShipmentStatus::Pickup, $shipment->fresh()->status);
        $this->assertSame(OrderStatus::Dikirim, $order->fresh()->status);
        $this->assertDatabaseHas('webhook_events', [
            'provider' => 'biteship',
            'type' => 'shipping',
            'status' => 'processed',
        ]);

        $this->postJson(route('webhooks.shipping', ['provider' => 'biteship']), $payload, [
            'X-Biteship-Signature' => $this->signatureSecret,
        ])
            ->assertOk()
            ->assertJson(['duplicate' => true]);

        $this->assertDatabaseCount('webhook_events', 1);
    }

    public function test_biteship_webhook_rejects_invalid_signature(): void
    {
        $payload = [
            'event' => 'order.status',
            'order_id' => 'biteship-order-1',
            'courier_waybill_id' => 'JNE-WAYBILL-1',
            'status' => 'picked',
        ];

        $this->postJson(route('webhooks.shipping', ['provider' => 'biteship']), $payload, [
            'X-Biteship-Signature' => 'wrong-secret',
        ])
            ->assertStatus(401)
            ->assertJson(['status' => 'error']);

        $this->assertDatabaseCount('webhook_events', 0);
        $this->assertDatabaseHas('integration_logs', [
            'event' => 'callback.invalid',
            'status' => 'failed',
        ]);
    }

    public function test_biteship_verification_request_with_empty_body_is_accepted(): void
    {
        $this->call(
            'POST',
            route('webhooks.shipping', ['provider' => 'biteship']),
            [],
            [],
            [],
            ['HTTP_X-Biteship-Signature' => $this->signatureSecret, 'CONTENT_TYPE' => 'application/json'],
            '',
        )
            ->assertOk()
            ->assertJson(['status' => 'ok']);
    }
}

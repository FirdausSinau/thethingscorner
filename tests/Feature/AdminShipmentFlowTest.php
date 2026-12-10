<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminShipmentFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private ProductVariant $variant;

    private Address $address;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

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

    public function test_admin_can_create_shipment_and_update_tracking_to_selesai(): void
    {
        $order = $this->packedOrder();

        $this->actingAs($this->admin)
            ->post(route('admin.orders.shipment.store', $order), [
                'courier' => 'JNE',
                'service' => 'REG',
                'weight_grams' => 1200,
                'cost' => 9000,
                'tracking_number' => 'MANUAL-123',
            ])
            ->assertRedirect();

        $shipment = $order->latestShipment()->firstOrFail();

        $this->assertSame('manual', $shipment->provider);
        $this->assertSame('MANUAL-123', $shipment->tracking_number);
        $this->assertSame(ShipmentStatus::Pending, $shipment->status);

        $this->actingAs($this->admin)
            ->patch(route('admin.shipments.tracking', $shipment), [
                'status' => ShipmentStatus::Pickup->value,
                'description' => 'Dijemput kurir',
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Dikirim, $order->fresh()->status);

        $this->actingAs($this->admin)
            ->patch(route('admin.shipments.tracking', $shipment->fresh()), [
                'status' => ShipmentStatus::InTransit->value,
                'description' => 'Dalam perjalanan',
            ])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->patch(route('admin.shipments.tracking', $shipment->fresh()), [
                'status' => ShipmentStatus::Delivered->value,
                'description' => 'Diterima',
            ])
            ->assertRedirect();

        $this->assertSame(ShipmentStatus::Delivered, $shipment->fresh()->status);
        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);

        $this->actingAs($this->buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('MANUAL-123')
            ->assertSee('Diterima');
    }

    public function test_shipment_without_tracking_uses_fake_provider(): void
    {
        $order = $this->packedOrder();

        $this->actingAs($this->admin)
            ->post(route('admin.orders.shipment.store', $order), [
                'courier' => 'JNE',
                'service' => 'REG',
            ])
            ->assertRedirect();

        $shipment = $order->latestShipment()->firstOrFail();

        $this->assertSame('fake', $shipment->provider);
        $this->assertNotNull($shipment->tracking_number);
        $this->assertStringStartsWith('FAKE-JNE-', $shipment->tracking_number);
    }

    public function test_admin_can_mark_shipment_lost(): void
    {
        $order = $this->packedOrder();

        $this->actingAs($this->admin)->post(route('admin.orders.shipment.store', $order), [
            'courier' => 'JNE',
            'service' => 'REG',
            'tracking_number' => 'LOST-1',
        ]);

        $shipment = $order->latestShipment()->firstOrFail();

        $this->actingAs($this->admin)
            ->patch(route('admin.shipments.tracking', $shipment), [
                'status' => ShipmentStatus::Pickup->value,
                'description' => 'Dijemput',
            ]);

        $this->actingAs($this->admin)
            ->post(route('admin.shipments.lost', $shipment->fresh()), [
                'description' => 'Paket hilang di transit',
            ])
            ->assertRedirect();

        $this->assertSame(ShipmentStatus::Lost, $shipment->fresh()->status);
        $this->assertSame(OrderStatus::Dikirim, $order->fresh()->status);
        $this->assertNotNull($shipment->fresh()->lost_at);
        $this->assertDatabaseHas('integration_logs', [
            'type' => 'shipping',
            'event' => 'shipping.tracking_updated',
        ]);
    }

    public function test_admin_can_mark_shipment_returned(): void
    {
        $order = $this->packedOrder();

        $this->actingAs($this->admin)->post(route('admin.orders.shipment.store', $order), [
            'courier' => 'JNE',
            'service' => 'REG',
            'tracking_number' => 'RETURN-1',
        ]);

        $shipment = $order->latestShipment()->firstOrFail();

        $this->actingAs($this->admin)
            ->patch(route('admin.shipments.tracking', $shipment), [
                'status' => ShipmentStatus::Pickup->value,
                'description' => 'Dijemput',
            ]);

        $this->actingAs($this->admin)
            ->post(route('admin.shipments.returned', $shipment->fresh()), [
                'description' => 'Alamat tidak ditemukan',
            ])
            ->assertRedirect();

        $this->assertSame(ShipmentStatus::Returned, $shipment->fresh()->status);
        $this->assertSame(OrderStatus::Dikirim, $order->fresh()->status);
        $this->assertNotNull($shipment->fresh()->returned_at);
    }
}

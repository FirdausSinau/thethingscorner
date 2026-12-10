<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product\ProductVariant;
use App\Models\Refund;
use App\Models\Shipment;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use App\Services\Shipping\TrackingEvent;
use App\Services\ShippingService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RefundFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private ProductVariant $variant;

    private Address $address;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);

        $this->buyer = User::factory()->create();
        $this->variant = ProductVariant::query()->where('stock', '>', 3)->firstOrFail();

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

    private function admin(UserRole $role = UserRole::AdminMaster): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'is_active' => true])->save();

        return $user;
    }

    private function paidOrder(): Order
    {
        app(CartService::class)->add($this->buyer, $this->variant, 1);

        $order = app(CheckoutService::class)->placeOrder(
            $this->buyer,
            $this->address,
            PaymentMethod::ManualTransfer,
        );

        $payments = app(PaymentService::class);
        $payments->markPaid($payments->createForOrder($order, PaymentMethod::ManualTransfer));

        return $order->fresh();
    }

    private function shipment(Order $order, string $resi): Shipment
    {
        $admin = $this->admin(UserRole::Admin);
        app(OrderStatusService::class)->change($order->fresh(), OrderStatus::Dikemas, $admin);

        return app(ShippingService::class)->createForOrder(
            $order->fresh(),
            'JNE',
            'REG',
            1000,
            9000,
            $resi,
        );
    }

    public function test_admin_master_can_refund_before_shipment_via_route(): void
    {
        $stockBefore = $this->variant->fresh()->stock;
        $order = $this->paidOrder();
        $master = $this->admin();

        $this->actingAs($master)
            ->post(route('admin.orders.refund', $order), [
                'type' => Refund::TYPE_BEFORE_SHIPMENT,
                'amount' => $order->total,
                'reason' => 'Pembeli membatalkan',
            ])
            ->assertRedirect();

        $refund = Refund::query()->firstOrFail();

        $this->assertSame(Refund::STATUS_PROCESSED, $refund->status);
        $this->assertSame($master->id, $refund->requested_by);
        $this->assertSame(PaymentStatus::Refunded, $order->latestPayment()->first()->status);
        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        $this->assertSame($stockBefore, $this->variant->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'reference_type' => 'order',
            'reference_id' => $order->id,
            'type' => 'return',
        ]);

        $this->actingAs($master)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Refund sebelum kirim')
            ->assertSee('Rp '.number_format($order->total, 0, ',', '.'));
    }

    public function test_refund_after_delivery_requires_evidence_and_keeps_order_selesai(): void
    {
        Storage::fake('local');

        $order = $this->paidOrder();
        $stockAfterPayment = $this->variant->fresh()->stock;
        $shipment = $this->shipment($order, 'RESI-AFTER');

        $shipping = app(ShippingService::class);
        $shipping->updateTracking($shipment, new TrackingEvent('RESI-AFTER', ShipmentStatus::Pickup, 'Dijemput', now()));
        $shipping->updateTracking($shipment->fresh(), new TrackingEvent('RESI-AFTER', ShipmentStatus::InTransit, 'Dalam perjalanan', now()));
        $shipping->updateTracking($shipment->fresh(), new TrackingEvent('RESI-AFTER', ShipmentStatus::Delivered, 'Diterima', now()));

        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);

        $master = $this->admin();

        $this->actingAs($master)
            ->post(route('admin.orders.refund', $order), [
                'type' => Refund::TYPE_AFTER_DELIVERY,
                'amount' => $order->total,
                'reason' => 'Barang tidak sesuai',
                'terms' => '1',
                'evidence' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $refund = Refund::query()->firstOrFail();

        $this->assertSame(Refund::TYPE_AFTER_DELIVERY, $refund->type);
        $this->assertNotNull($refund->evidence_path);
        Storage::disk('local')->assertExists($refund->evidence_path);
        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);
        $this->assertSame($stockAfterPayment, $this->variant->fresh()->stock);
        $this->assertSame(PaymentStatus::Refunded, $order->latestPayment()->first()->status);

        $this->actingAs($this->buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Refund setelah diterima');
    }

    public function test_refund_after_delivery_without_evidence_is_rejected(): void
    {
        $order = $this->paidOrder();
        $shipment = $this->shipment($order, 'RESI-NO-EVIDENCE');
        $shipping = app(ShippingService::class);
        $shipping->updateTracking($shipment, new TrackingEvent('RESI-NO-EVIDENCE', ShipmentStatus::Pickup, 'Dijemput', now()));
        $shipping->updateTracking($shipment->fresh(), new TrackingEvent('RESI-NO-EVIDENCE', ShipmentStatus::InTransit, 'Dalam perjalanan', now()));
        $shipping->updateTracking($shipment->fresh(), new TrackingEvent('RESI-NO-EVIDENCE', ShipmentStatus::Delivered, 'Diterima', now()));

        $this->actingAs($this->admin())
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.refund', $order), [
                'type' => Refund::TYPE_AFTER_DELIVERY,
                'amount' => $order->total,
                'reason' => 'Barang tidak sesuai',
                'terms' => '1',
            ])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('refunds', 0);
        $this->assertSame(PaymentStatus::Paid, $order->latestPayment()->first()->status);
    }

    public function test_returned_shipment_refund_restocks_order(): void
    {
        $stockBefore = $this->variant->fresh()->stock;
        $order = $this->paidOrder();
        $shipment = $this->shipment($order, 'RESI-RETURN');

        $shipping = app(ShippingService::class);
        $shipping->updateTracking($shipment, new TrackingEvent('RESI-RETURN', ShipmentStatus::Pickup, 'Dijemput', now()));
        $shipping->updateTracking($shipment->fresh(), new TrackingEvent('RESI-RETURN', ShipmentStatus::Returned, 'Kembali ke toko', now()));

        $this->actingAs($this->admin())
            ->post(route('admin.orders.refund', $order), [
                'type' => Refund::TYPE_RETURNED,
                'amount' => $order->total,
                'reason' => 'Paket kembali',
                'terms' => '1',
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        $this->assertSame($stockBefore, $this->variant->fresh()->stock);
        $this->assertSame(PaymentStatus::Refunded, $order->latestPayment()->first()->status);
    }

    public function test_lost_shipment_refund_does_not_restock_order(): void
    {
        Storage::fake('local');

        $order = $this->paidOrder();
        $stockAfterPayment = $this->variant->fresh()->stock;
        $shipment = $this->shipment($order, 'RESI-LOST');

        $shipping = app(ShippingService::class);
        $shipping->updateTracking($shipment, new TrackingEvent('RESI-LOST', ShipmentStatus::Pickup, 'Dijemput', now()));
        $shipping->updateTracking($shipment->fresh(), new TrackingEvent('RESI-LOST', ShipmentStatus::Lost, 'Paket hilang', now()));

        $this->actingAs($this->admin())
            ->post(route('admin.orders.refund', $order), [
                'type' => Refund::TYPE_LOST,
                'amount' => $order->total,
                'reason' => 'Paket hilang',
                'terms' => '1',
                'evidence' => UploadedFile::fake()->create('bukti.png', 100, 'image/png'),
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        $this->assertSame($stockAfterPayment, $this->variant->fresh()->stock);
        $this->assertSame(PaymentStatus::Refunded, $order->latestPayment()->first()->status);
    }

    public function test_regular_admin_cannot_process_refund(): void
    {
        $order = $this->paidOrder();

        $this->actingAs($this->admin(UserRole::Admin))
            ->post(route('admin.orders.refund', $order), [
                'type' => Refund::TYPE_BEFORE_SHIPMENT,
                'amount' => $order->total,
                'reason' => 'Coba refund',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_admin_master_can_download_refund_evidence_but_regular_admin_cannot(): void
    {
        Storage::fake('local');

        $order = $this->paidOrder();
        $shipment = $this->shipment($order, 'RESI-EVIDENCE');
        $shipping = app(ShippingService::class);
        $shipping->updateTracking($shipment, new TrackingEvent('RESI-EVIDENCE', ShipmentStatus::Pickup, 'Dijemput', now()));
        $shipping->updateTracking($shipment->fresh(), new TrackingEvent('RESI-EVIDENCE', ShipmentStatus::InTransit, 'Dalam perjalanan', now()));
        $shipping->updateTracking($shipment->fresh(), new TrackingEvent('RESI-EVIDENCE', ShipmentStatus::Delivered, 'Diterima', now()));

        $master = $this->admin();

        $this->actingAs($master)->post(route('admin.orders.refund', $order), [
            'type' => Refund::TYPE_AFTER_DELIVERY,
            'amount' => $order->total,
            'reason' => 'Barang rusak',
            'terms' => '1',
            'evidence' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ]);

        $refund = Refund::query()->firstOrFail();

        $this->actingAs($master)
            ->get(route('admin.orders.refund.evidence', [$order, $refund]))
            ->assertOk();

        $this->actingAs($this->admin(UserRole::Admin))
            ->get(route('admin.orders.refund.evidence', [$order, $refund]))
            ->assertForbidden();
    }
}

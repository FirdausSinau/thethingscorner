<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product\ProductVariant;
use App\Models\Refund;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CriticalPathE2ETest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_checkout_payment_shipping_and_refund_complete(): void
    {
        Storage::fake('local');

        $this->seed(CatalogSeeder::class);

        $variant = ProductVariant::query()->where('stock', '>', 3)->firstOrFail();
        $stockBefore = $variant->stock;

        $this->post(route('cart.store'), [
            'variant_id' => $variant->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Checkout sebagai tamu');

        $address = [
            'recipient' => 'Tamu E2E',
            'phone' => '081200000001',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'postal_code' => '40132',
            'detail' => 'Jl. E2E No. 1',
            'guest_email' => 'e2e@example.test',
        ];

        $this->post(route('checkout.store'), $address + ['action' => 'rates'])
            ->assertRedirect(route('checkout.index'));

        $rates = session('checkout_rates');
        $this->assertNotEmpty($rates);

        $place = $this->post(route('checkout.store'), $address + [
            'action' => 'place',
            'payment_method' => 'manual_transfer',
            'shipping_option' => $rates[0]['courier'].'|'.$rates[0]['service'],
            'accepted_privacy' => '1',
            'accepted_terms' => '1',
        ]);

        $place->assertRedirect();
        $paymentUrl = $place->headers->get('Location');
        $this->assertStringContainsString('/pembayaran', $paymentUrl);

        $order = Order::query()->firstOrFail();
        $this->assertNull($order->user_id);
        $this->assertSame('e2e@example.test', $order->guest_email);
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->status);

        parse_str((string) parse_url($paymentUrl, PHP_URL_QUERY), $query);
        $token = (string) ($query['token'] ?? '');
        $this->assertNotSame('', $token);

        $this->get($paymentUrl)
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Transfer manual');

        $this->post(route('orders.payment.proof', ['order' => $order, 'token' => $token]), [
            'proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $cashier = $this->admin(UserRole::Admin);
        $master = $this->admin(UserRole::AdminMaster);
        $payment = $order->latestPayment()->firstOrFail();

        $this->actingAs($cashier)
            ->post(route('admin.payments.verify', $payment))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Dibayar, $order->fresh()->status);
        $this->assertSame($stockBefore - 1, $variant->fresh()->stock);

        $this->actingAs($cashier)
            ->patch(route('admin.orders.status', $order), ['status' => OrderStatus::Dikemas->value])
            ->assertRedirect();

        $this->actingAs($cashier)
            ->post(route('admin.orders.shipment.store', $order), [
                'courier' => 'JNE',
                'service' => 'REG',
                'tracking_number' => 'E2E-RESI-1',
                'cost' => 9000,
            ])
            ->assertRedirect();

        $shipment = $order->latestShipment()->firstOrFail();

        foreach (['PICKUP', 'IN_TRANSIT', 'DELIVERED'] as $status) {
            $this->actingAs($cashier)
                ->patch(route('admin.shipments.tracking', $shipment->fresh()), [
                    'status' => $status,
                    'description' => 'E2E '.$status,
                ])
                ->assertRedirect();
        }

        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);

        $this->actingAs($master)
            ->post(route('admin.orders.refund', $order), [
                'type' => Refund::TYPE_AFTER_DELIVERY,
                'amount' => $order->total,
                'reason' => 'Barang tidak sesuai setelah diterima',
                'terms' => '1',
                'evidence' => UploadedFile::fake()->create('refund.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame($stockBefore - 1, $variant->fresh()->stock);
        $this->assertDatabaseHas('refunds', [
            'order_id' => $order->id,
            'type' => Refund::TYPE_AFTER_DELIVERY,
            'status' => Refund::STATUS_PROCESSED,
        ]);

        $this->get(route('guest.orders.show', ['order' => $order, 'token' => $token]))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Refund setelah diterima')
            ->assertSee('E2E-RESI-1');
    }

    private function admin(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'is_active' => true])->save();

        return $user;
    }
}

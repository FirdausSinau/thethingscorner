<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Product\ProductVariant;
use App\Models\Refund;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerSelfServiceE2ETest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    private function master(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => UserRole::AdminMaster, 'is_active' => true])->save();

        return $user;
    }

    public function test_guest_cancels_paid_order_and_admin_master_refunds(): void
    {
        $variant = ProductVariant::query()->where('stock', '>', 3)->firstOrFail();
        $stockBefore = $variant->stock;

        app(CartService::class)->addGuest('e2e-self-service', $variant, 1);

        $result = app(CheckoutService::class)->placeGuestOrder(
            sessionId: 'e2e-self-service',
            customer: [
                'guest_name' => 'Tamu E2E',
                'guest_email' => 'tamu-e2e@example.test',
                'guest_phone' => '081200000003',
                'recipient' => 'Tamu E2E',
                'phone' => '081200000003',
                'address' => 'Jl. E2E No. 3',
                'city' => 'Bandung',
                'postal_code' => '40132',
            ],
            paymentMethod: PaymentMethod::ManualTransfer,
        );

        $order = $result['order'];
        $token = $result['token'];

        $payments = app(PaymentService::class);
        $payment = $payments->createForOrder($order, PaymentMethod::ManualTransfer);
        $payments->markPaid($payment);

        $this->assertSame($stockBefore - 1, $variant->fresh()->stock);

        $this->post(route('orders.cancel', [
            'order' => $order->order_code,
            'token' => $token,
        ]))->assertRedirect();

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        $this->assertSame($stockBefore, $variant->fresh()->stock);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);

        $refund = Refund::query()->firstOrFail();
        $this->assertSame(Refund::STATUS_REQUESTED, $refund->status);

        $this->actingAs($this->master())
            ->post(route('admin.orders.refund.approve', [$order, $refund]), [
                'notes' => 'Disetujui E2E',
            ])
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(Refund::STATUS_PROCESSED, $refund->fresh()->status);
        $this->assertSame($stockBefore, $variant->fresh()->stock);

        $this->get(route('guest.orders.show', ['order' => $order->order_code, 'token' => $token]))
            ->assertOk()
            ->assertSee('Dibatalkan')
            ->assertSee('Refund sebelum kirim');
    }

    public function test_buyer_confirms_delivered_order_and_receives_notification(): void
    {
        $buyer = User::factory()->create();
        $variant = ProductVariant::query()->where('stock', '>', 3)->firstOrFail();

        $address = Address::create([
            'user_id' => $buyer->id,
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

        app(CartService::class)->add($buyer, $variant, 1);

        $order = app(CheckoutService::class)->placeOrder(
            $buyer,
            $address,
            PaymentMethod::ManualTransfer,
        );

        $order->forceFill(['status' => OrderStatus::Dikirim])->save();

        $this->actingAs($buyer)
            ->post(route('orders.confirm', ['order' => $order->order_code]))
            ->assertRedirect();

        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);
        $this->assertSame(1, $buyer->notifications()->count());

        $this->actingAs($buyer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Status pesanan diperbarui')
            ->assertSee($order->order_code);
    }
}

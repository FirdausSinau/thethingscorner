<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product\ProductVariant;
use App\Models\Refund;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerOrderActionTest extends TestCase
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

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

        return $user;
    }

    private function order(): Order
    {
        app(CartService::class)->add($this->buyer, $this->variant, 1);

        return app(CheckoutService::class)->placeOrder(
            $this->buyer,
            $this->address,
            PaymentMethod::ManualTransfer,
        );
    }

    private function pay(Order $order): void
    {
        $payments = app(PaymentService::class);
        $payments->markPaid($payments->createForOrder($order, PaymentMethod::ManualTransfer));
    }

    public function test_buyer_cancels_unpaid_order_and_releases_reservation(): void
    {
        $order = $this->order();
        $reserved = $this->variant->fresh()->stock_reserved;

        $this->actingAs($this->buyer)
            ->post(route('orders.cancel', ['order' => $order->order_code]))
            ->assertRedirect();

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        $this->assertSame($reserved - 1, $this->variant->fresh()->stock_reserved);
        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_buyer_cancels_paid_order_and_creates_refund_request(): void
    {
        $stockBefore = $this->variant->fresh()->stock;
        $order = $this->order();
        $this->pay($order);

        $this->actingAs($this->buyer)
            ->post(route('orders.cancel', ['order' => $order->order_code]))
            ->assertRedirect();

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        $this->assertSame($stockBefore, $this->variant->fresh()->stock);
        $this->assertDatabaseHas('refunds', [
            'order_id' => $order->id,
            'type' => Refund::TYPE_BEFORE_SHIPMENT,
            'status' => Refund::STATUS_REQUESTED,
        ]);
        $this->assertSame(PaymentStatus::Paid, $order->latestPayment()->first()->status);
    }

    public function test_buyer_cannot_cancel_after_packed(): void
    {
        $order = $this->order();
        $this->pay($order);

        app(OrderStatusService::class)->change($order->fresh(), OrderStatus::Dikemas, $this->admin());

        $this->actingAs($this->buyer)
            ->from(route('orders.show', ['order' => $order->order_code]))
            ->post(route('orders.cancel', ['order' => $order->order_code]))
            ->assertRedirect(route('orders.show', ['order' => $order->order_code]))
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Dikemas, $order->fresh()->status);
    }

    public function test_other_buyer_cannot_cancel_order(): void
    {
        $order = $this->order();
        $other = User::factory()->create();

        $this->actingAs($other)
            ->post(route('orders.cancel', ['order' => $order->order_code]))
            ->assertNotFound();
    }

    public function test_guest_can_cancel_with_token(): void
    {
        app(CartService::class)->addGuest('guest-cancel-session', $this->variant, 1);

        $result = app(CheckoutService::class)->placeGuestOrder(
            sessionId: 'guest-cancel-session',
            customer: [
                'guest_name' => 'Tamu',
                'guest_email' => 'tamu-cancel@example.test',
                'guest_phone' => '081200000000',
                'recipient' => 'Tamu',
                'phone' => '081200000000',
                'address' => 'Jl. Tamu No. 1',
                'city' => 'Bandung',
                'postal_code' => '40132',
            ],
            paymentMethod: PaymentMethod::ManualTransfer,
        );

        $this->post(route('orders.cancel', [
            'order' => $result['order']->order_code,
            'token' => $result['token'],
        ]))->assertRedirect();

        $this->assertSame(OrderStatus::Dibatalkan, $result['order']->fresh()->status);
    }

    public function test_guest_cannot_cancel_without_token(): void
    {
        app(CartService::class)->addGuest('guest-no-token-session', $this->variant, 1);

        $result = app(CheckoutService::class)->placeGuestOrder(
            sessionId: 'guest-no-token-session',
            customer: [
                'guest_name' => 'Tamu',
                'guest_email' => 'tamu-no-token@example.test',
                'guest_phone' => '081200000000',
                'recipient' => 'Tamu',
                'phone' => '081200000000',
                'address' => 'Jl. Tamu No. 1',
                'city' => 'Bandung',
                'postal_code' => '40132',
            ],
            paymentMethod: PaymentMethod::ManualTransfer,
        );

        $this->post(route('orders.cancel', ['order' => $result['order']->order_code]))
            ->assertNotFound();
    }

    public function test_buyer_confirms_delivered_order(): void
    {
        $order = $this->order();
        $order->forceFill(['status' => OrderStatus::Dikirim])->save();

        $this->actingAs($this->buyer)
            ->post(route('orders.confirm', ['order' => $order->order_code]))
            ->assertRedirect();

        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);
    }

    public function test_buyer_cannot_confirm_before_delivered(): void
    {
        $order = $this->order();

        $this->actingAs($this->buyer)
            ->from(route('orders.show', ['order' => $order->order_code]))
            ->post(route('orders.confirm', ['order' => $order->order_code]))
            ->assertRedirect(route('orders.show', ['order' => $order->order_code]))
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::MenungguPembayaran, $order->fresh()->status);
    }

    public function test_guest_can_confirm_with_token(): void
    {
        app(CartService::class)->addGuest('guest-confirm-session', $this->variant, 1);

        $result = app(CheckoutService::class)->placeGuestOrder(
            sessionId: 'guest-confirm-session',
            customer: [
                'guest_name' => 'Tamu',
                'guest_email' => 'tamu-confirm@example.test',
                'guest_phone' => '081200000000',
                'recipient' => 'Tamu',
                'phone' => '081200000000',
                'address' => 'Jl. Tamu No. 1',
                'city' => 'Bandung',
                'postal_code' => '40132',
            ],
            paymentMethod: PaymentMethod::ManualTransfer,
        );

        $result['order']->forceFill(['status' => OrderStatus::Dikirim])->save();

        $this->post(route('orders.confirm', [
            'order' => $result['order']->order_code,
            'token' => $result['token'],
        ]))->assertRedirect();

        $this->assertSame(OrderStatus::Selesai, $result['order']->fresh()->status);
    }
}

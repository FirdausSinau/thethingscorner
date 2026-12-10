<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product\ProductVariant;
use App\Models\Refund;
use App\Models\User;
use App\Notifications\OrderStatusChanged;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use App\Services\RefundService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);

        $this->buyer = User::factory()->create();
        $variant = ProductVariant::query()->where('stock', '>', 3)->firstOrFail();

        $address = Address::create([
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

        app(CartService::class)->add($this->buyer, $variant, 1);

        $this->order = app(CheckoutService::class)->placeOrder(
            $this->buyer,
            $address,
            PaymentMethod::ManualTransfer,
        );
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

        return $user;
    }

    public function test_buyer_sees_only_own_notifications(): void
    {
        $other = User::factory()->create();

        $this->buyer->notify(new OrderStatusChanged($this->order, OrderStatus::MenungguPembayaran, OrderStatus::Dibayar));
        $otherOrder = Order::create([
            'order_code' => 'TTC-OTHER-1',
            'user_id' => $other->id,
            'channel' => \App\Enums\OrderChannel::Web,
            'status' => OrderStatus::Dibayar,
            'payment_method' => PaymentMethod::ManualTransfer,
            'subtotal' => 1000,
            'shipping_cost' => 0,
            'total' => 1000,
            'recipient' => 'Lain',
            'phone' => '0800',
            'address' => 'Jl. Lain',
            'city' => 'Bandung',
            'postal_code' => '40132',
        ]);
        $other->notify(new OrderStatusChanged($otherOrder, OrderStatus::MenungguPembayaran, OrderStatus::Dibayar));

        $this->actingAs($this->buyer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($this->order->order_code)
            ->assertDontSee($otherOrder->order_code);
    }

    public function test_buyer_can_mark_notification_as_read(): void
    {
        $this->buyer->notify(new OrderStatusChanged($this->order, OrderStatus::MenungguPembayaran, OrderStatus::Dibayar));
        $notification = $this->buyer->notifications()->firstOrFail();

        $this->actingAs($this->buyer)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_buyer_can_mark_all_notifications_as_read(): void
    {
        $this->buyer->notify(new OrderStatusChanged($this->order, OrderStatus::MenungguPembayaran, OrderStatus::Dibayar));
        $this->buyer->notify(new OrderStatusChanged($this->order, OrderStatus::Dibayar, OrderStatus::Dikemas));

        $this->actingAs($this->buyer)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $this->buyer->unreadNotifications()->count());
    }

    public function test_guest_is_redirected_from_notifications(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_order_status_change_creates_notification(): void
    {
        $this->order->forceFill(['status' => OrderStatus::Dibayar])->save();

        app(OrderStatusService::class)->change($this->order->fresh(), OrderStatus::Dikemas, $this->admin());

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->buyer->id,
            'notifiable_type' => User::class,
        ]);
        $this->assertSame(1, $this->buyer->notifications()->count());
    }

    public function test_refund_approval_creates_notification(): void
    {
        $payments = app(PaymentService::class);
        $payments->markPaid($payments->createForOrder($this->order, PaymentMethod::ManualTransfer));

        $refund = app(RefundService::class)->requestCancellation($this->order->fresh(), $this->buyer);

        $master = User::factory()->create();
        $master->forceFill(['role' => UserRole::AdminMaster, 'is_active' => true])->save();

        app(RefundService::class)->approve($refund, $master);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->buyer->id,
            'type' => \App\Notifications\RefundStatusChanged::class,
        ]);
    }
}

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
use App\Services\RefundService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerSelfServiceReviewFixTest extends TestCase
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

    private function master(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => UserRole::AdminMaster, 'is_active' => true])->save();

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

    private function shipment(Order $order, ShipmentStatus $status): Shipment
    {
        return Shipment::create([
            'order_id' => $order->id,
            'provider' => 'fake',
            'courier' => 'JNE',
            'service' => 'REG',
            'tracking_number' => 'FIX-'.$order->order_code,
            'cost' => 9000,
            'weight_grams' => 1000,
            'status' => $status,
        ]);
    }

    public function test_refund_cta_is_visible_for_completed_order(): void
    {
        $order = $this->paidOrder();
        $order->forceFill(['status' => OrderStatus::Selesai])->save();

        $this->actingAs($this->buyer)
            ->get(route('orders.show', ['order' => $order->order_code]))
            ->assertOk()
            ->assertSee('Ajukan refund');
    }

    public function test_buyer_cannot_confirm_lost_shipment(): void
    {
        $order = $this->paidOrder();
        $order->forceFill(['status' => OrderStatus::Dikirim])->save();
        $this->shipment($order, ShipmentStatus::Lost);

        $this->actingAs($this->buyer)
            ->from(route('orders.show', ['order' => $order->order_code]))
            ->post(route('orders.confirm', ['order' => $order->order_code]))
            ->assertRedirect(route('orders.show', ['order' => $order->order_code]))
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Dikirim, $order->fresh()->status);
    }

    public function test_buyer_cannot_confirm_returned_shipment(): void
    {
        $order = $this->paidOrder();
        $order->forceFill(['status' => OrderStatus::Dikirim])->save();
        $this->shipment($order, ShipmentStatus::Returned);

        $this->actingAs($this->buyer)
            ->from(route('orders.show', ['order' => $order->order_code]))
            ->post(route('orders.confirm', ['order' => $order->order_code]))
            ->assertRedirect(route('orders.show', ['order' => $order->order_code]))
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Dikirim, $order->fresh()->status);
    }

    public function test_buyer_can_rerequest_refund_after_rejection(): void
    {
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();

        $first = app(RefundService::class)->request(
            order: $order,
            requester: $this->buyer,
            type: Refund::TYPE_BEFORE_SHIPMENT,
            amount: $payment->amount,
            reason: 'Pertama',
            termsAccepted: true,
        );

        app(RefundService::class)->reject($first, $this->master(), 'Bukti kurang');

        $this->actingAs($this->buyer)
            ->get(route('orders.refund.create', ['order' => $order->order_code]))
            ->assertOk();

        $this->actingAs($this->buyer)
            ->post(route('orders.refund.store', ['order' => $order->order_code]), [
                'amount' => $payment->amount,
                'reason' => 'Kedua',
                'terms' => '1',
            ])
            ->assertRedirect();

        $this->assertSame(2, Refund::query()->where('order_id', $order->id)->count());
        $this->assertSame(1, Refund::query()->where('order_id', $order->id)->where('status', Refund::STATUS_REJECTED)->count());
        $this->assertSame(1, Refund::query()->where('order_id', $order->id)->where('status', Refund::STATUS_REQUESTED)->count());
    }

    public function test_rejected_cancellation_refund_can_be_settled_by_admin_direct_refund(): void
    {
        $stockBefore = $this->variant->fresh()->stock;
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();
        $master = $this->master();

        $refund = app(RefundService::class)->requestCancellation($order, $this->buyer);

        app(OrderStatusService::class)->change(
            $order->fresh(),
            OrderStatus::Dibatalkan,
            $master,
            'Dibatalkan pembeli',
            force: true,
        );

        app(RefundService::class)->reject($refund, $master, 'Ditolak dulu');

        $this->actingAs($master)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Refund sebelum kirim');

        $this->actingAs($master)
            ->post(route('admin.orders.refund', $order), [
                'type' => Refund::TYPE_BEFORE_SHIPMENT,
                'amount' => $payment->amount,
                'reason' => 'Settle manual setelah reject',
            ])
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame($stockBefore, $this->variant->fresh()->stock);
    }

    public function test_deactivated_buyer_cannot_cancel_or_request_refund(): void
    {
        $order = $this->paidOrder();
        $this->buyer->forceFill(['is_active' => false])->save();

        $this->actingAs($this->buyer)
            ->post(route('orders.cancel', ['order' => $order->order_code]))
            ->assertNotFound();

        $this->actingAs($this->buyer)
            ->post(route('orders.refund.store', ['order' => $order->order_code]), [
                'amount' => $order->total,
                'reason' => 'Coba',
                'terms' => '1',
            ])
            ->assertNotFound();
    }

    public function test_duplicate_refund_error_is_visible_on_order_page(): void
    {
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();

        app(RefundService::class)->request(
            order: $order,
            requester: $this->buyer,
            type: Refund::TYPE_BEFORE_SHIPMENT,
            amount: $payment->amount,
            reason: 'Pertama',
            termsAccepted: true,
        );

        $this->actingAs($this->buyer)
            ->from(route('orders.show', ['order' => $order->order_code]))
            ->post(route('orders.refund.store', ['order' => $order->order_code]), [
                'amount' => $payment->amount,
                'reason' => 'Kedua',
                'terms' => '1',
            ])
            ->assertRedirect(route('orders.show', ['order' => $order->order_code]));

        $this->actingAs($this->buyer)
            ->get(route('orders.show', ['order' => $order->order_code]))
            ->assertSee('sudah punya refund');
    }

    public function test_partial_refund_request_is_rejected(): void
    {
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();

        $this->actingAs($this->buyer)
            ->from(route('orders.refund.create', ['order' => $order->order_code]))
            ->post(route('orders.refund.store', ['order' => $order->order_code]), [
                'amount' => $payment->amount - 1,
                'reason' => 'Sebagian',
                'terms' => '1',
            ])
            ->assertRedirect(route('orders.refund.create', ['order' => $order->order_code]))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_direct_admin_refund_is_rejected_when_request_pending(): void
    {
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();

        app(RefundService::class)->request(
            order: $order,
            requester: $this->buyer,
            type: Refund::TYPE_BEFORE_SHIPMENT,
            amount: $payment->amount,
            reason: 'Menunggu review',
            termsAccepted: true,
        );

        $this->actingAs($this->master())
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.refund', $order), [
                'type' => Refund::TYPE_BEFORE_SHIPMENT,
                'amount' => $payment->amount,
                'reason' => 'Direct refund',
            ])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHasErrors('payment');

        $this->assertSame(1, Refund::query()->where('order_id', $order->id)->count());
        $this->assertSame(Refund::STATUS_REQUESTED, Refund::query()->firstOrFail()->status);
    }

    public function test_guest_refund_without_token_is_not_found(): void
    {
        app(CartService::class)->addGuest('guest-no-refund-token', $this->variant, 1);

        $result = app(CheckoutService::class)->placeGuestOrder(
            sessionId: 'guest-no-refund-token',
            customer: [
                'guest_name' => 'Tamu',
                'guest_email' => 'tamu-no-refund@example.test',
                'guest_phone' => '081200000000',
                'recipient' => 'Tamu',
                'phone' => '081200000000',
                'address' => 'Jl. Tamu No. 1',
                'city' => 'Bandung',
                'postal_code' => '40132',
            ],
            paymentMethod: PaymentMethod::ManualTransfer,
        );

        $payments = app(PaymentService::class);
        $payments->markPaid($payments->createForOrder($result['order'], PaymentMethod::ManualTransfer));

        $this->post(route('orders.refund.store', ['order' => $result['order']->order_code]), [
            'amount' => $result['order']->total,
            'reason' => 'Tanpa token',
            'terms' => '1',
        ])->assertNotFound();
    }

    public function test_cancel_button_is_hidden_when_refund_request_is_active(): void
    {
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();

        app(RefundService::class)->request(
            order: $order,
            requester: $this->buyer,
            type: Refund::TYPE_BEFORE_SHIPMENT,
            amount: $payment->amount,
            reason: 'Menunggu review',
            termsAccepted: true,
        );

        $this->actingAs($this->buyer)
            ->get(route('orders.show', ['order' => $order->order_code]))
            ->assertOk()
            ->assertDontSee('Batalkan pesanan');
    }
}

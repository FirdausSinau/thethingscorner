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
use App\Services\PaymentService;
use App\Services\RefundService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RefundRequestUiTest extends TestCase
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

    public function test_buyer_can_open_refund_form_for_paid_order(): void
    {
        $order = $this->paidOrder();

        $this->actingAs($this->buyer)
            ->get(route('orders.refund.create', ['order' => $order->order_code]))
            ->assertOk()
            ->assertSee('Ajukan refund')
            ->assertSee($order->order_code)
            ->assertSee('Rp '.number_format($order->total, 0, ',', '.'));
    }

    public function test_buyer_can_submit_refund_request(): void
    {
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();

        $this->actingAs($this->buyer)
            ->post(route('orders.refund.store', ['order' => $order->order_code]), [
                'amount' => $payment->amount,
                'reason' => 'Ukuran tidak cocok',
                'terms' => '1',
            ])
            ->assertRedirect(route('orders.show', ['order' => $order->order_code]));

        $this->assertDatabaseHas('refunds', [
            'order_id' => $order->id,
            'type' => Refund::TYPE_BEFORE_SHIPMENT,
            'status' => Refund::STATUS_REQUESTED,
        ]);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_refund_form_requires_evidence_for_after_delivery(): void
    {
        $order = $this->paidOrder();
        $order->forceFill(['status' => OrderStatus::Selesai])->save();
        $payment = $order->latestPayment()->firstOrFail();

        $this->actingAs($this->buyer)
            ->from(route('orders.refund.create', ['order' => $order->order_code]))
            ->post(route('orders.refund.store', ['order' => $order->order_code]), [
                'amount' => $payment->amount,
                'reason' => 'Barang rusak',
                'terms' => '1',
            ])
            ->assertRedirect(route('orders.refund.create', ['order' => $order->order_code]))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_duplicate_refund_request_is_rejected_by_ui(): void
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
            ->from(route('orders.refund.create', ['order' => $order->order_code]))
            ->post(route('orders.refund.store', ['order' => $order->order_code]), [
                'amount' => $payment->amount,
                'reason' => 'Kedua',
                'terms' => '1',
            ])
            ->assertRedirect(route('orders.refund.create', ['order' => $order->order_code]))
            ->assertSessionHasErrors('payment');

        $this->assertSame(1, Refund::query()->where('order_id', $order->id)->count());
    }

    public function test_admin_master_can_approve_request_from_order_page(): void
    {
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();

        $refund = app(RefundService::class)->requestCancellation($order, $this->buyer);

        $this->actingAs($this->admin())
            ->post(route('admin.orders.refund.approve', [$order, $refund]), [
                'notes' => 'Disetujui',
            ])
            ->assertRedirect();

        $this->assertSame(Refund::STATUS_PROCESSED, $refund->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
    }

    public function test_admin_master_can_reject_request_with_note(): void
    {
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();
        $refund = app(RefundService::class)->requestCancellation($order, $this->buyer);

        $this->actingAs($this->admin())
            ->post(route('admin.orders.refund.reject', [$order, $refund]), [
                'notes' => 'Bukti belum lengkap',
            ])
            ->assertRedirect();

        $this->assertSame(Refund::STATUS_REJECTED, $refund->fresh()->status);
        $this->assertSame('Bukti belum lengkap', $refund->fresh()->notes);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_regular_admin_cannot_approve_request(): void
    {
        $order = $this->paidOrder();
        $refund = app(RefundService::class)->requestCancellation($order, $this->buyer);

        $this->actingAs($this->admin(UserRole::Admin))
            ->post(route('admin.orders.refund.approve', [$order, $refund]), [
                'notes' => 'Coba',
            ])
            ->assertForbidden();

        $this->assertSame(Refund::STATUS_REQUESTED, $refund->fresh()->status);
    }

    public function test_guest_can_submit_refund_request_with_token(): void
    {
        app(CartService::class)->addGuest('guest-refund-ui-session', $this->variant, 1);

        $result = app(CheckoutService::class)->placeGuestOrder(
            sessionId: 'guest-refund-ui-session',
            customer: [
                'guest_name' => 'Tamu',
                'guest_email' => 'tamu-refund-ui@example.test',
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

        $this->post(route('orders.refund.store', [
            'order' => $result['order']->order_code,
            'token' => $result['token'],
        ]), [
            'amount' => $result['order']->total,
            'reason' => 'Tamu berubah pikiran',
            'terms' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('refunds', [
            'order_id' => $result['order']->id,
            'status' => Refund::STATUS_REQUESTED,
        ]);
    }
}

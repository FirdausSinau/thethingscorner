<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product\ProductVariant;
use App\Models\Refund;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use App\Services\RefundService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MinorFixesTest extends TestCase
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

    private function guestOrder(): array
    {
        app(CartService::class)->addGuest('minor-guest-'.uniqid(), $this->variant, 1);

        $sessionId = (string) CartItem::query()
            ->whereNull('user_id')
            ->latest('id')
            ->firstOrFail()
            ->session_id;

        return app(CheckoutService::class)->placeGuestOrder(
            sessionId: $sessionId,
            customer: [
                'guest_name' => 'Tamu',
                'guest_email' => 'tamu-minor@example.test',
                'guest_phone' => '081200000000',
                'recipient' => 'Tamu',
                'phone' => '081200000000',
                'address' => 'Jl. Tamu No. 1',
                'city' => 'Bandung',
                'postal_code' => '40132',
            ],
            paymentMethod: PaymentMethod::ManualTransfer,
        );
    }

    public function test_before_shipment_refund_request_requires_terms(): void
    {
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();

        $this->expectException(ValidationException::class);

        app(RefundService::class)->request(
            order: $order,
            requester: $this->buyer,
            type: Refund::TYPE_BEFORE_SHIPMENT,
            amount: $payment->amount,
            reason: 'Tanpa T&C',
        );
    }

    public function test_refund_approval_and_rejection_write_integration_logs(): void
    {
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();
        $first = app(RefundService::class)->request(
            order: $order,
            requester: $this->buyer,
            type: Refund::TYPE_BEFORE_SHIPMENT,
            amount: $payment->amount,
            reason: 'Disetujui',
            termsAccepted: true,
        );

        app(RefundService::class)->approve($first, $this->master());

        $this->assertDatabaseHas('integration_logs', [
            'type' => 'refund',
            'event' => 'refund.approved',
        ]);

        $order2 = $this->paidOrderForSecondOrder();
        $payment2 = $order2->latestPayment()->firstOrFail();
        $second = app(RefundService::class)->request(
            order: $order2,
            requester: $this->buyer,
            type: Refund::TYPE_BEFORE_SHIPMENT,
            amount: $payment2->amount,
            reason: 'Ditolak',
            termsAccepted: true,
        );

        app(RefundService::class)->reject($second, $this->master(), 'Tidak memenuhi syarat');

        $this->assertDatabaseHas('integration_logs', [
            'type' => 'refund',
            'event' => 'refund.rejected',
        ]);
    }

    private function paidOrderForSecondOrder(): Order
    {
        $this->variant = ProductVariant::query()->where('stock', '>', 3)->firstOrFail();

        return $this->paidOrder();
    }

    public function test_database_rejects_second_active_refund_request(): void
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

        $this->expectException(QueryException::class);

        Refund::create([
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'type' => Refund::TYPE_BEFORE_SHIPMENT,
            'amount' => $payment->amount,
            'reason' => 'Kedua',
            'status' => Refund::STATUS_REQUESTED,
        ]);
    }

    public function test_buyer_sees_rejection_notes(): void
    {
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();
        $refund = app(RefundService::class)->request(
            order: $order,
            requester: $this->buyer,
            type: Refund::TYPE_BEFORE_SHIPMENT,
            amount: $payment->amount,
            reason: 'Minta refund',
            termsAccepted: true,
        );

        app(RefundService::class)->reject($refund, $this->master(), 'Bukti kurang jelas');

        $this->actingAs($this->buyer)
            ->get(route('orders.show', ['order' => $order->order_code]))
            ->assertOk()
            ->assertSee('Catatan admin: Bukti kurang jelas');
    }

    public function test_admin_pending_refund_is_rendered_once(): void
    {
        $order = $this->paidOrder();
        $payment = $order->latestPayment()->firstOrFail();

        app(RefundService::class)->request(
            order: $order,
            requester: $this->buyer,
            type: Refund::TYPE_BEFORE_SHIPMENT,
            amount: $payment->amount,
            reason: 'Menunggu',
            termsAccepted: true,
        );

        $response = $this->actingAs($this->master())
            ->get(route('admin.orders.show', $order))
            ->assertOk();

        $this->assertSame(1, substr_count($response->getContent(), 'Refund sebelum kirim'));
    }

    public function test_guest_can_cancel_with_signed_url(): void
    {
        $result = $this->guestOrder();
        $url = URL::temporarySignedRoute('orders.cancel', now()->addMinutes(30), ['order' => $result['order']->order_code]);

        $this->post($url)->assertRedirect();

        $this->assertSame(OrderStatus::Dibatalkan, $result['order']->fresh()->status);
    }

    public function test_guest_can_confirm_with_signed_url(): void
    {
        $result = $this->guestOrder();
        $result['order']->forceFill(['status' => OrderStatus::Dikirim])->save();

        $url = URL::temporarySignedRoute('orders.confirm', now()->addMinutes(30), ['order' => $result['order']->order_code]);

        $this->post($url)->assertRedirect();

        $this->assertSame(OrderStatus::Selesai, $result['order']->fresh()->status);
    }

    public function test_guest_can_request_refund_with_signed_url(): void
    {
        $result = $this->guestOrder();
        $payments = app(PaymentService::class);
        $payments->markPaid($payments->createForOrder($result['order'], PaymentMethod::ManualTransfer));

        $url = URL::temporarySignedRoute('orders.refund.store', now()->addMinutes(30), ['order' => $result['order']->order_code]);

        $this->post($url, [
            'amount' => $result['order']->total,
            'reason' => 'Tamu refund',
            'terms' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('refunds', [
            'order_id' => $result['order']->id,
            'status' => Refund::STATUS_REQUESTED,
        ]);
    }

    public function test_guest_action_routes_are_rate_limited(): void
    {
        $result = $this->guestOrder();

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('orders.cancel', ['order' => $result['order']->order_code]))
                ->assertNotFound();
        }

        $this->post(route('orders.cancel', ['order' => $result['order']->order_code]))
            ->assertStatus(429);
    }
}

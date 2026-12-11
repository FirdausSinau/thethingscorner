<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product\ProductVariant;
use App\Models\Refund;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use App\Services\RefundService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RefundRequestServiceTest extends TestCase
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

    /**
     * @return array{0:Order,1:Payment}
     */
    private function paidOrder(): array
    {
        app(CartService::class)->add($this->buyer, $this->variant, 1);

        $order = app(CheckoutService::class)->placeOrder(
            $this->buyer,
            $this->address,
            PaymentMethod::ManualTransfer,
        );

        $payments = app(PaymentService::class);
        $payment = $payments->createForOrder($order, PaymentMethod::ManualTransfer);
        $payments->markPaid($payment);

        return [$order->fresh(), $payment->fresh()];
    }

    public function test_cancellation_refund_is_requested_without_changing_payment(): void
    {
        [$order, $payment] = $this->paidOrder();
        $stockAfterPayment = $this->variant->fresh()->stock;

        $refund = app(RefundService::class)->requestCancellation($order, $this->buyer);

        $this->assertSame(Refund::STATUS_REQUESTED, $refund->status);
        $this->assertSame(Refund::TYPE_BEFORE_SHIPMENT, $refund->type);
        $this->assertSame($payment->amount, $refund->amount);
        $this->assertSame($this->buyer->id, $refund->requested_by);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Dibayar, $order->fresh()->status);
        $this->assertSame($stockAfterPayment, $this->variant->fresh()->stock);
    }

    public function test_buyer_refund_request_does_not_change_payment_or_stock(): void
    {
        [$order, $payment] = $this->paidOrder();
        $stockAfterPayment = $this->variant->fresh()->stock;

        $refund = app(RefundService::class)->request(
            order: $order,
            requester: $this->buyer,
            type: Refund::TYPE_BEFORE_SHIPMENT,
            amount: $payment->amount,
            reason: 'Berubah pikiran',
            termsAccepted: true,
        );

        $this->assertSame(Refund::STATUS_REQUESTED, $refund->status);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Dibayar, $order->fresh()->status);
        $this->assertSame($stockAfterPayment, $this->variant->fresh()->stock);
    }

    public function test_duplicate_active_refund_request_is_rejected(): void
    {
        [$order, $payment] = $this->paidOrder();

        app(RefundService::class)->requestCancellation($order, $this->buyer);

        try {
            app(RefundService::class)->request(
                order: $order,
                requester: $this->buyer,
                type: Refund::TYPE_BEFORE_SHIPMENT,
                amount: $payment->amount,
                reason: 'Coba dua kali',
                termsAccepted: true,
            );

            $this->fail('Refund ganda seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment', $e->errors());
        }

        $this->assertSame(1, Refund::query()->where('order_id', $order->id)->count());
    }

    public function test_admin_master_approves_cancellation_refund_without_restocking_twice(): void
    {
        $stockBefore = $this->variant->fresh()->stock;
        [$order, $payment] = $this->paidOrder();
        $master = $this->admin();

        $refund = app(RefundService::class)->requestCancellation($order, $this->buyer);

        app(OrderStatusService::class)->change(
            $order->fresh(),
            OrderStatus::Dibatalkan,
            $master,
            'Dibatalkan pembeli',
            force: true,
        );

        $this->assertSame($stockBefore, $this->variant->fresh()->stock);

        app(RefundService::class)->approve($refund, $master, 'Refund pembatalan');

        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(Refund::STATUS_PROCESSED, $refund->fresh()->status);
        $this->assertSame($stockBefore, $this->variant->fresh()->stock);
    }

    public function test_admin_master_approves_before_shipment_request_and_cancels_order(): void
    {
        $stockBefore = $this->variant->fresh()->stock;
        [$order, $payment] = $this->paidOrder();
        $refund = app(RefundService::class)->request(
            order: $order,
            requester: $this->buyer,
            type: Refund::TYPE_BEFORE_SHIPMENT,
            amount: $payment->amount,
            reason: 'Berubah pikiran',
            termsAccepted: true,
        );

        app(RefundService::class)->approve($refund, $this->admin());

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(Refund::STATUS_PROCESSED, $refund->fresh()->status);
        $this->assertSame($stockBefore, $this->variant->fresh()->stock);
    }

    public function test_admin_master_rejects_request_without_refunding_payment(): void
    {
        [, $payment] = $this->paidOrder();
        $order = Order::query()->firstOrFail();

        $refund = app(RefundService::class)->requestCancellation($order, $this->buyer);

        app(RefundService::class)->reject($refund, $this->admin(), 'Bukti tidak cukup');

        $this->assertSame(Refund::STATUS_REJECTED, $refund->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Dibayar, $order->fresh()->status);
    }

    public function test_regular_admin_cannot_approve_refund_request(): void
    {
        [$order] = $this->paidOrder();
        $refund = app(RefundService::class)->requestCancellation($order, $this->buyer);

        $this->expectException(AuthorizationException::class);

        app(RefundService::class)->approve($refund, $this->admin(UserRole::Admin));
    }
}

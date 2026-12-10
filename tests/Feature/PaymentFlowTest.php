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
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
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

    /**
     * @return array{0:Order,1:Payment}
     */
    private function paidOrder(PaymentMethod $method = PaymentMethod::ManualTransfer): array
    {
        app(CartService::class)->add($this->buyer, $this->variant, 1);

        $order = app(CheckoutService::class)->placeOrder($this->buyer, $this->address, $method);
        $payment = app(PaymentService::class)->createForOrder($order, $method);

        return [$order, $payment];
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

        return $admin;
    }

    public function test_buyer_can_open_payment_page(): void
    {
        [$order, $payment] = $this->paidOrder();

        $this->actingAs($this->buyer)
            ->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Transfer manual')
            ->assertSee($payment->external_id);
    }

    public function test_buyer_can_upload_manual_proof_and_admin_can_verify(): void
    {
        Storage::fake('local');

        [$order, $payment] = $this->paidOrder();
        $stockBefore = $this->variant->fresh()->stock;

        $this->actingAs($this->buyer)
            ->post(route('orders.payment.proof', $order), [
                'proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('orders.payment', $order));

        $payment->refresh();
        $this->assertNotNull($payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee($payment->external_id);

        $this->actingAs($admin)
            ->get(route('admin.payments.proof', $payment))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.payments.verify', $payment))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Dibayar, $order->fresh()->status);
        $this->assertSame($stockBefore - 1, $this->variant->fresh()->stock);
    }

    public function test_admin_can_reject_proof_with_reason(): void
    {
        Storage::fake('local');

        [$order, $payment] = $this->paidOrder();

        $this->actingAs($this->buyer)
            ->post(route('orders.payment.proof', $order), [
                'proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.payments.reject', $payment), ['note' => 'Nominal tidak sesuai'])
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame('Nominal tidak sesuai', $payment->fresh()->rejection_reason);

        $this->actingAs($admin)
            ->get(route('admin.payments.show', $payment))
            ->assertOk()
            ->assertSee('Nominal tidak sesuai');
    }

    public function test_guest_can_open_payment_page_with_token(): void
    {
        $sessionId = 'guest-payment-session';
        app(CartService::class)->addGuest($sessionId, $this->variant, 1);

        $result = app(CheckoutService::class)->placeGuestOrder(
            sessionId: $sessionId,
            customer: [
                'guest_name' => 'Tamu',
                'guest_email' => 'tamu@example.test',
                'guest_phone' => '081200000000',
                'recipient' => 'Tamu',
                'phone' => '081200000000',
                'address' => 'Jl. Tamu No. 1',
                'city' => 'Bandung',
                'postal_code' => '40132',
            ],
            paymentMethod: PaymentMethod::ManualTransfer,
        );

        app(PaymentService::class)->createForOrder($result['order'], PaymentMethod::ManualTransfer);

        $this->get(route('orders.payment', $result['order']))
            ->assertNotFound();

        $this->get(route('orders.payment', [
            'order' => $result['order'],
            'token' => $result['token'],
        ]))
            ->assertOk()
            ->assertSee($result['order']->order_code);
    }

    public function test_fake_payment_can_be_simulated(): void
    {
        config(['payment.fake.enabled' => true]);

        [$order, $payment] = $this->paidOrder(PaymentMethod::Qris);

        $this->assertSame('fake', $payment->provider);

        $this->actingAs($this->buyer)
            ->post(route('orders.payment.simulate', $order))
            ->assertRedirect(route('orders.payment', $order));

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Dibayar, $order->fresh()->status);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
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

class BuyerPaymentUiTest extends TestCase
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

    private function placeOrder(PaymentMethod $method = PaymentMethod::ManualTransfer): Order
    {
        app(CartService::class)->add($this->buyer, $this->variant, 1);

        return app(CheckoutService::class)->placeOrder(
            $this->buyer,
            $this->address,
            $method,
            9000,
            'JNE',
            'REG',
        );
    }

    public function test_owner_can_open_payment_page_and_pending_payment_is_created(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->buyer)
            ->get(route('payments.show', ['order' => $order->order_code]))
            ->assertOk()
            ->assertSee('Transfer manual')
            ->assertSee('Nomor rekening')
            ->assertSee('Unggah bukti');

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'method' => PaymentMethod::ManualTransfer->value,
            'status' => PaymentStatus::Pending->value,
            'amount' => $order->total,
        ]);
    }

    public function test_gateway_payment_page_renders_instructions(): void
    {
        $qris = $this->placeOrder(PaymentMethod::Qris);

        $this->actingAs($this->buyer)
            ->get(route('payments.show', ['order' => $qris->order_code]))
            ->assertOk()
            ->assertSee('QR simulasi')
            ->assertSee('Kode:');

        $va = $this->placeOrder(PaymentMethod::Va);

        $this->actingAs($this->buyer)
            ->get(route('payments.show', ['order' => $va->order_code]))
            ->assertOk()
            ->assertSee('Nomor VA');

        $ewallet = $this->placeOrder(PaymentMethod::Ewallet);

        $this->actingAs($this->buyer)
            ->get(route('payments.show', ['order' => $ewallet->order_code]))
            ->assertOk()
            ->assertSee('Kode pembayaran');
    }

    public function test_other_buyer_cannot_open_payment_page(): void
    {
        $order = $this->placeOrder();
        $otherBuyer = User::factory()->create();

        $this->actingAs($otherBuyer)
            ->get(route('payments.show', ['order' => $order->order_code]))
            ->assertNotFound();
    }

    public function test_guest_is_redirected_and_admin_is_forbidden(): void
    {
        $order = $this->placeOrder();

        $admin = User::factory()->create();
        $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

        $this->get(route('payments.show', ['order' => $order->order_code]))
            ->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->get(route('payments.show', ['order' => $order->order_code]))
            ->assertForbidden();
    }

    public function test_manual_proof_can_be_uploaded_from_payment_page(): void
    {
        Storage::fake('local');

        $order = $this->placeOrder();
        $payment = app(PaymentService::class)->createForOrder($order, PaymentMethod::ManualTransfer);

        $this->actingAs($this->buyer)
            ->post(route('payments.proof', ['order' => $order->order_code]), [
                'proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertNotNull($payment->fresh()->proof_path);
        Storage::disk('local')->assertExists($payment->fresh()->proof_path);
    }

    public function test_invalid_proof_is_rejected(): void
    {
        Storage::fake('local');

        $order = $this->placeOrder();
        app(PaymentService::class)->createForOrder($order, PaymentMethod::ManualTransfer);

        $this->actingAs($this->buyer)
            ->post(route('payments.proof', ['order' => $order->order_code]), [
                'proof' => UploadedFile::fake()->create('bukti.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('proof');

        $this->assertNull($order->fresh()->latestPayment->proof_path);
    }

    public function test_fake_payment_can_be_simulated_when_enabled(): void
    {
        config(['payment.fake.enabled' => true]);

        $order = $this->placeOrder();
        app(PaymentService::class)->createForOrder($order, PaymentMethod::ManualTransfer);

        $this->actingAs($this->buyer)
            ->get(route('payments.show', ['order' => $order->order_code]))
            ->assertOk()
            ->assertSee('Simulasikan pembayaran lunas');

        $this->actingAs($this->buyer)
            ->post(route('payments.simulate', ['order' => $order->order_code]))
            ->assertRedirect(route('payments.show', ['order' => $order->order_code]));

        $this->assertSame(OrderStatus::Dibayar, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->latestPayment->status);
    }

    public function test_simulation_is_blocked_when_disabled(): void
    {
        config(['payment.fake.enabled' => false]);

        $order = $this->placeOrder();
        app(PaymentService::class)->createForOrder($order, PaymentMethod::ManualTransfer);

        $this->actingAs($this->buyer)
            ->get(route('payments.show', ['order' => $order->order_code]))
            ->assertOk()
            ->assertDontSee('Simulasikan pembayaran lunas');

        $this->actingAs($this->buyer)
            ->post(route('payments.simulate', ['order' => $order->order_code]))
            ->assertNotFound();

        $this->assertSame(OrderStatus::MenungguPembayaran, $order->fresh()->status);
    }

    public function test_order_detail_shows_pay_now_link(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->buyer)
            ->get(route('orders.show', ['order' => $order->order_code]))
            ->assertOk()
            ->assertSee('Bayar sekarang')
            ->assertSee(route('payments.show', ['order' => $order->order_code]));
    }
}

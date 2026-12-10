<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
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
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private ProductVariant $variant;

    private Address $address;

    private string $serverKey = 'SB-Mid-server-test-key';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.payment.driver' => 'midtrans',
            'services.payment.midtrans.server_key' => $this->serverKey,
            'services.payment.midtrans.client_key' => 'SB-Mid-client-test-key',
            'services.payment.midtrans.is_production' => false,
        ]);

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

    private function makeOrder(): Order
    {
        app(CartService::class)->add($this->buyer, $this->variant, 1);

        return app(CheckoutService::class)->placeOrder(
            $this->buyer,
            $this->address,
            PaymentMethod::Qris,
        );
    }

    private function makeMidtransPayment(?Order $order = null): Payment
    {
        $order ??= $this->makeOrder();

        return Payment::create([
            'order_id' => $order->id,
            'provider' => 'midtrans',
            'method' => PaymentMethod::Qris,
            'external_id' => 'MIDTRANS-'.$order->order_code,
            'amount' => (int) $order->total,
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Payment $payment, array $overrides = []): array
    {
        $payload = array_merge([
            'transaction_id' => 'trx-'.md5($payment->external_id),
            'order_id' => $payment->external_id,
            'status_code' => '200',
            'gross_amount' => number_format($payment->amount, 2, '.', ''),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
        ], $overrides);

        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$this->serverKey,
        );

        return $payload;
    }

    public function test_midtrans_snap_creates_payment_and_redirect_url(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/*' => Http::response([
                'token' => 'snap-token-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-123',
            ], 201),
        ]);

        $order = $this->makeOrder();

        $payment = app(PaymentService::class)->createForOrder($order, PaymentMethod::Qris);

        $this->assertSame('midtrans', $payment->provider);
        $this->assertSame('MIDTRANS-'.$order->order_code, $payment->external_id);
        $this->assertSame(
            'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-123',
            $payment->payment_url,
        );

        Http::assertSent(function ($request) use ($payment, $order): bool {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request['transaction_details']['order_id'] === $payment->external_id
                && (int) $request['transaction_details']['gross_amount'] === (int) $order->total
                && $request->hasHeader('Authorization');
        });
    }

    public function test_payment_page_shows_midtrans_redirect_link(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/*' => Http::response([
                'token' => 'snap-token-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-123',
            ], 201),
        ]);

        $order = $this->makeOrder();
        app(PaymentService::class)->createForOrder($order, PaymentMethod::Qris);

        $this->actingAs($this->buyer)
            ->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('Buka halaman pembayaran')
            ->assertSee('https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-123', false);
    }

    public function test_valid_signature_marks_payment_paid(): void
    {
        $order = $this->makeOrder();
        $payment = $this->makeMidtransPayment($order);
        $stockBefore = $this->variant->fresh()->stock;

        $this->postJson(
            route('webhooks.payment', ['provider' => 'midtrans']),
            $this->payload($payment),
        )
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'payment_status' => 'PAID',
                'order_status' => 'DIBAYAR',
            ]);

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Dibayar, $order->fresh()->status);
        $this->assertSame($stockBefore - 1, $this->variant->fresh()->stock);
        $this->assertDatabaseHas('webhook_events', [
            'provider' => 'midtrans',
            'status' => 'processed',
        ]);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $order = $this->makeOrder();
        $payment = $this->makeMidtransPayment($order);

        $payload = $this->payload($payment);
        $payload['signature_key'] = str_repeat('a', 128);

        $this->postJson(route('webhooks.payment', ['provider' => 'midtrans']), $payload)
            ->assertStatus(401)
            ->assertJson(['status' => 'error']);

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->fresh()->status);
        $this->assertDatabaseHas('integration_logs', [
            'event' => 'callback.invalid',
            'status' => 'failed',
        ]);
        $this->assertDatabaseCount('webhook_events', 0);
    }

    public function test_duplicate_midtrans_event_is_processed_once(): void
    {
        $order = $this->makeOrder();
        $payment = $this->makeMidtransPayment($order);
        $payload = $this->payload($payment);
        $stockBefore = $this->variant->fresh()->stock;

        $this->postJson(route('webhooks.payment', ['provider' => 'midtrans']), $payload)->assertOk();

        $this->postJson(route('webhooks.payment', ['provider' => 'midtrans']), $payload)
            ->assertOk()
            ->assertJson(['duplicate' => true]);

        $this->assertSame($stockBefore - 1, $this->variant->fresh()->stock);
        $this->assertDatabaseCount('webhook_events', 1);
        $this->assertDatabaseHas('integration_logs', [
            'event' => 'webhook.duplicate',
            'status' => 'ignored',
        ]);
    }

    public function test_expire_notification_releases_reservation(): void
    {
        $order = $this->makeOrder();
        $payment = $this->makeMidtransPayment($order);
        $reservedBefore = $this->variant->fresh()->stock_reserved;
        $stockBefore = $this->variant->fresh()->stock;

        $this->postJson(
            route('webhooks.payment', ['provider' => 'midtrans']),
            $this->payload($payment, [
                'transaction_status' => 'expire',
                'status_code' => '407',
            ]),
        )
            ->assertOk()
            ->assertJson([
                'payment_status' => 'EXPIRED',
                'order_status' => 'KEDALUWARSA',
            ]);

        $this->assertSame(PaymentStatus::Expired, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Kedaluwarsa, $order->fresh()->status);
        $this->assertSame($stockBefore, $this->variant->fresh()->stock);
        $this->assertSame($reservedBefore - 1, $this->variant->fresh()->stock_reserved);
    }

    public function test_refund_notification_marks_payment_refunded_without_changing_order(): void
    {
        $order = $this->makeOrder();
        $payment = $this->makeMidtransPayment($order);

        $this->postJson(
            route('webhooks.payment', ['provider' => 'midtrans']),
            $this->payload($payment),
        )->assertOk();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);

        $this->postJson(
            route('webhooks.payment', ['provider' => 'midtrans']),
            $this->payload($payment, [
                'transaction_status' => 'refund',
                'status_code' => '200',
            ]),
        )
            ->assertOk()
            ->assertJson(['payment_status' => 'REFUNDED']);

        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Dibayar, $order->fresh()->status);
        $this->assertDatabaseHas('integration_logs', [
            'event' => 'payment.refunded_provider',
            'status' => 'processed',
        ]);
    }

    public function test_challenge_capture_does_not_mark_payment_paid(): void
    {
        $order = $this->makeOrder();
        $payment = $this->makeMidtransPayment($order);

        $this->postJson(
            route('webhooks.payment', ['provider' => 'midtrans']),
            $this->payload($payment, [
                'transaction_status' => 'capture',
                'fraud_status' => 'challenge',
            ]),
        )->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->fresh()->status);
        $this->assertDatabaseHas('integration_logs', [
            'event' => 'callback.ignored',
            'status' => 'ignored',
        ]);
    }

    public function test_snap_failure_does_not_create_payment(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/*' => Http::response([
                'error_messages' => ['Merchant tidak aktif.'],
            ], 401),
        ]);

        $order = $this->makeOrder();

        try {
            app(PaymentService::class)->createForOrder($order, PaymentMethod::Qris);
            $this->fail('Pembuatan pembayaran seharusnya gagal.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment', $e->errors());
        }

        $this->assertDatabaseCount('payments', 0);
    }
}

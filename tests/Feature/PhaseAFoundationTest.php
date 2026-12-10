<?php

namespace Tests\Feature;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PrivacyConsent;
use App\Models\Product\ProductVariant;
use App\Models\Refund;
use App\Models\User;
use App\Models\WebhookEvent;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseAFoundationTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        $this->variant = ProductVariant::query()->firstOrFail();
    }

    private function guestOrder(): Order
    {
        return Order::create([
            'order_code' => 'TTC-GUEST-'.Str::upper(Str::random(6)),
            'user_id' => null,
            'guest_name' => 'Tamu',
            'guest_email' => 'tamu@example.test',
            'guest_phone' => '081200000000',
            'guest_access_token_hash' => hash('sha256', 'guest-token'),
            'customer_email' => 'tamu@example.test',
            'customer_phone' => '081200000000',
            'channel' => OrderChannel::Web,
            'status' => OrderStatus::MenungguPembayaran,
            'payment_method' => PaymentMethod::ManualTransfer,
            'subtotal' => 250000,
            'shipping_cost' => 0,
            'total' => 250000,
            'recipient' => 'Tamu',
            'phone' => '081200000000',
            'address' => 'Jl. Contoh No. 1',
            'city' => 'Bandung',
            'postal_code' => '40132',
        ]);
    }

    public function test_guest_order_can_be_created_without_user(): void
    {
        $order = $this->guestOrder();

        $this->assertTrue($order->isGuest());
        $this->assertNull($order->user);
        $this->assertSame('tamu@example.test', $order->customer_email);
    }

    public function test_guest_can_lookup_order_with_code_and_email(): void
    {
        $order = $this->guestOrder();

        $response = $this->post(route('guest.orders.lookup.store'), [
            'order_code' => $order->order_code,
            'email' => 'tamu@example.test',
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('/lacak-pesanan/'.$order->order_code, $response->headers->get('Location'));

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee($order->order_code);
    }

    public function test_guest_order_show_requires_valid_token(): void
    {
        $order = $this->guestOrder();
        $order->forceFill(['guest_access_token_hash' => hash('sha256', 'valid-token')])->save();

        $this->get(route('guest.orders.show', $order))
            ->assertNotFound();

        $this->get(route('guest.orders.show', ['order' => $order, 'token' => 'valid-token']))
            ->assertOk()
            ->assertSee($order->order_code);
    }

    public function test_guest_cart_item_can_be_created_with_session(): void
    {
        $item = CartItem::create([
            'user_id' => null,
            'session_id' => 'guest-session-1',
            'variant_id' => $this->variant->id,
            'qty' => 1,
        ]);

        $this->assertTrue($item->isGuest());
        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'session_id' => 'guest-session-1',
        ]);
    }

    public function test_refund_record_can_be_created_for_guest_order(): void
    {
        $order = $this->guestOrder();
        $payment = Payment::create([
            'order_id' => $order->id,
            'provider' => 'manual',
            'method' => PaymentMethod::ManualTransfer,
            'external_id' => 'MANUAL-'.$order->order_code,
            'amount' => $order->total,
        ]);

        $refund = Refund::create([
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'type' => Refund::TYPE_LOST,
            'amount' => $order->total,
            'reason' => 'Paket hilang',
            'status' => Refund::STATUS_REQUESTED,
        ]);

        $this->assertSame($refund->id, $order->latestRefund->id);
        $this->assertSame($refund->id, $payment->refunds()->first()->id);
        $this->assertDatabaseHas('refunds', ['id' => $refund->id, 'type' => Refund::TYPE_LOST]);
    }

    public function test_webhook_event_is_unique_per_provider_and_event(): void
    {
        WebhookEvent::create([
            'provider' => 'midtrans',
            'event_id' => 'evt-1',
            'type' => 'payment',
            'status' => WebhookEvent::STATUS_RECEIVED,
        ]);

        $this->assertDatabaseHas('webhook_events', [
            'provider' => 'midtrans',
            'event_id' => 'evt-1',
        ]);

        $this->expectException(QueryException::class);

        WebhookEvent::create([
            'provider' => 'midtrans',
            'event_id' => 'evt-1',
            'type' => 'payment',
            'status' => WebhookEvent::STATUS_RECEIVED,
        ]);
    }

    public function test_privacy_consent_is_recorded(): void
    {
        $user = User::factory()->create();

        $consent = PrivacyConsent::create([
            'user_id' => $user->id,
            'type' => PrivacyConsent::TYPE_PRIVACY_POLICY,
            'version' => '2026-12-10',
            'accepted_at' => now(),
        ]);

        $this->assertSame($user->id, $consent->user->id);
        $this->assertDatabaseHas('privacy_consents', [
            'user_id' => $user->id,
            'type' => PrivacyConsent::TYPE_PRIVACY_POLICY,
        ]);
    }
}

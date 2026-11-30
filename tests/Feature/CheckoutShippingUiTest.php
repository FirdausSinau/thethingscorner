<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutShippingUiTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);

        $this->buyer = User::factory()->create();
        $this->variant = ProductVariant::query()->where('stock', '>', 3)->firstOrFail();
        $this->variant->color->product->update(['weight_grams' => 1000]);

        Address::create([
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

    private function addToCart(int $qty = 1): void
    {
        app(CartService::class)->add($this->buyer, $this->variant, $qty);
    }

    public function test_checkout_page_shows_shipping_section_and_fake_rates(): void
    {
        $this->addToCart();

        $this->actingAs($this->buyer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Pengiriman')
            ->assertSee('Cek ongkir')
            ->assertSee('JNE REG')
            ->assertSee('SiCepat REG');
    }

    public function test_buyer_can_fetch_shipping_rates(): void
    {
        $this->addToCart();

        $this->actingAs($this->buyer)
            ->getJson(route('checkout.shipping-rates', [
                'city' => 'Bandung',
                'postal_code' => '40132',
            ]))
            ->assertOk()
            ->assertJsonPath('weight_grams', 1000)
            ->assertJsonPath('rates.0.courier', 'JNE')
            ->assertJsonPath('rates.0.service', 'REG')
            ->assertJsonPath('rates.0.cost', 9000);
    }

    public function test_guest_cannot_fetch_shipping_rates(): void
    {
        $this->getJson(route('checkout.shipping-rates', [
            'city' => 'Bandung',
            'postal_code' => '40132',
        ]))->assertUnauthorized();
    }

    public function test_admin_cannot_fetch_shipping_rates(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

        $this->actingAs($admin)
            ->getJson(route('checkout.shipping-rates', [
                'city' => 'Bandung',
                'postal_code' => '40132',
            ]))
            ->assertForbidden();
    }

    public function test_checkout_uses_server_rate_and_ignores_posted_cost(): void
    {
        $this->addToCart();

        $this->actingAs($this->buyer)
            ->post(route('checkout.store'), [
                'recipient' => 'Budi Santoso',
                'phone' => '081234567890',
                'province' => 'Jawa Barat',
                'city' => 'Bandung',
                'district' => 'Coblong',
                'postal_code' => '40132',
                'detail' => 'Jl. Contoh No. 1',
                'payment_method' => 'manual_transfer',
                'shipping_courier' => 'JNE',
                'shipping_service' => 'REG',
                'shipping_cost' => 1,
            ])
            ->assertRedirect(route('orders.index'));

        $order = Order::query()->firstOrFail();

        $this->assertSame(9000, $order->shipping_cost);
        $this->assertSame('JNE', $order->shipping_courier);
        $this->assertSame('REG', $order->shipping_service);
        $this->assertSame($order->subtotal + 9000, $order->total);
    }

    public function test_unknown_shipping_service_is_rejected(): void
    {
        $this->addToCart();

        $this->actingAs($this->buyer)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), [
                'recipient' => 'Budi Santoso',
                'phone' => '081234567890',
                'province' => 'Jawa Barat',
                'city' => 'Bandung',
                'district' => 'Coblong',
                'postal_code' => '40132',
                'detail' => 'Jl. Contoh No. 1',
                'payment_method' => 'manual_transfer',
                'shipping_courier' => 'JNE',
                'shipping_service' => 'PALSU',
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors('shipping_courier');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
    }
}

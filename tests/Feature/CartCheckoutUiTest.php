<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartCheckoutUiTest extends TestCase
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
    }

    public function test_cart_page_lists_items(): void
    {
        app(CartService::class)->add($this->buyer, $this->variant, 2);

        $this->actingAs($this->buyer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee($this->variant->color->product->name)
            ->assertSee('Stok belum dikunci sampai checkout.');
    }

    public function test_cart_item_can_be_added_updated_and_removed_via_routes(): void
    {
        $this->actingAs($this->buyer)
            ->post(route('cart.store'), [
                'variant_id' => $this->variant->id,
                'qty' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $this->buyer->id,
            'variant_id' => $this->variant->id,
            'qty' => 1,
        ]);

        $item = $this->buyer->cartItems()->firstOrFail();

        $this->actingAs($this->buyer)
            ->patch(route('cart.update', $item), ['qty' => 2])
            ->assertRedirect();

        $this->assertSame(2, $item->fresh()->qty);

        $this->actingAs($this->buyer)
            ->delete(route('cart.destroy', $item))
            ->assertRedirect();

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_cart_can_be_cleared_via_route(): void
    {
        app(CartService::class)->add($this->buyer, $this->variant, 2);

        $this->actingAs($this->buyer)
            ->delete(route('cart.clear'))
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_checkout_page_renders_default_address_and_payment_methods(): void
    {
        app(CartService::class)->add($this->buyer, $this->variant, 1);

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

        $this->actingAs($this->buyer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Checkout')
            ->assertSee('Transfer manual')
            ->assertSee('Budi Santoso');
    }

    public function test_checkout_store_creates_order_and_redirects_to_order_list(): void
    {
        app(CartService::class)->add($this->buyer, $this->variant, 1);

        $address = [
            'recipient' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'postal_code' => '40132',
            'detail' => 'Jl. Contoh No. 1',
        ];

        $this->actingAs($this->buyer)
            ->post(route('checkout.store'), $address + ['action' => 'rates'])
            ->assertRedirect(route('checkout.index'));

        $rates = session('checkout_rates');
        $this->assertNotEmpty($rates);

        $response = $this->actingAs($this->buyer)->post(route('checkout.store'), $address + [
            'action' => 'place',
            'payment_method' => 'manual_transfer',
            'shipping_option' => $rates[0]['courier'].'|'.$rates[0]['service'],
            'accepted_privacy' => '1',
            'accepted_terms' => '1',
        ]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.payment', $order));
        $this->assertSame((int) $rates[0]['cost'], $order->shipping_cost);
        $this->assertSame($rates[0]['courier'], $order->shipping_courier);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'PENDING']);

        $this->actingAs($this->buyer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Menunggu pembayaran');
    }

    public function test_failed_checkout_does_not_leave_address_behind(): void
    {
        app(CartService::class)->add($this->buyer, $this->variant, 1);

        $this->variant->forceFill(['stock_reserved' => $this->variant->stock])->save();

        $address = [
            'recipient' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'postal_code' => '40132',
            'detail' => 'Jl. Contoh No. 1',
        ];

        $this->actingAs($this->buyer)
            ->post(route('checkout.store'), $address + ['action' => 'rates']);

        $rates = session('checkout_rates');

        $response = $this->actingAs($this->buyer)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), $address + [
                'action' => 'place',
                'payment_method' => 'manual_transfer',
                'shipping_option' => $rates[0]['courier'].'|'.$rates[0]['service'],
                'accepted_privacy' => '1',
                'accepted_terms' => '1',
            ]);

        $response->assertRedirect(route('checkout.index'));
        $response->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('addresses', 0);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_inactive_product_blocks_checkout_from_cart(): void
    {
        app(CartService::class)->add($this->buyer, $this->variant, 1);

        $this->variant->color->product->update(['is_active' => false]);

        $this->actingAs($this->buyer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Produk ini sudah tidak dijual')
            ->assertSee('Perbaiki item yang bertanda merah dulu sebelum checkout.')
            ->assertDontSee(route('checkout.index'));
    }

    public function test_insufficient_stock_blocks_checkout_from_cart(): void
    {
        app(CartService::class)->add($this->buyer, $this->variant, 1);

        $this->variant->forceFill(['stock_reserved' => $this->variant->stock])->save();

        $this->actingAs($this->buyer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Stok tersisa 0')
            ->assertSee('Perbaiki item yang bertanda merah dulu sebelum checkout.')
            ->assertDontSee(route('checkout.index'));
    }

    public function test_guest_can_open_empty_cart_and_is_redirected_from_empty_checkout(): void
    {
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Keranjang masih kosong');

        $this->get(route('checkout.index'))->assertRedirect(route('cart.index'));
    }

    public function test_guest_can_checkout_with_email_and_session_cart(): void
    {
        $stockBefore = $this->variant->stock;
        $reservedBefore = $this->variant->stock_reserved;

        $this->post(route('cart.store'), [
            'variant_id' => $this->variant->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'user_id' => null,
            'variant_id' => $this->variant->id,
            'qty' => 1,
        ]);

        $guestSession = CartItem::query()->whereNull('user_id')->firstOrFail()->session_id;

        $this->withSession(['guest_cart_id' => $guestSession])
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Checkout sebagai tamu')
            ->assertSee('Email');

        $address = [
            'recipient' => 'Tamu',
            'phone' => '081200000000',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'postal_code' => '40132',
            'detail' => 'Jl. Tamu No. 1',
            'guest_email' => 'tamu@example.test',
        ];

        $this->withSession(['guest_cart_id' => $guestSession])
            ->post(route('checkout.store'), $address + ['action' => 'rates'])
            ->assertRedirect(route('checkout.index'));

        $rates = session('checkout_rates');
        $this->assertNotEmpty($rates);

        $response = $this->withSession([
            'guest_cart_id' => $guestSession,
            'checkout_rates' => $rates,
        ])->post(route('checkout.store'), $address + [
            'action' => 'place',
            'payment_method' => 'manual_transfer',
            'shipping_option' => $rates[0]['courier'].'|'.$rates[0]['service'],
            'accepted_privacy' => '1',
            'accepted_terms' => '1',
        ]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect();
        $this->assertStringContainsString('/pesanan/'.$order->order_code.'/pembayaran', $response->headers->get('Location'));
        $this->assertNull($order->user_id);
        $this->assertSame('tamu@example.test', $order->guest_email);
        $this->assertSame((int) $rates[0]['cost'], $order->shipping_cost);
        $this->assertSame($stockBefore, $this->variant->fresh()->stock);
        $this->assertSame($reservedBefore + 1, $this->variant->fresh()->stock_reserved);
        $this->assertDatabaseCount('cart_items', 0);

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Menunggu pembayaran');
    }
}

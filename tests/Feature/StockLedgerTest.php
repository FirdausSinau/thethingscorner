<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderStatusService;
use App\Services\StockService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class StockLedgerTest extends TestCase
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
        $this->variant = ProductVariant::query()->where('stock', '>', 5)->firstOrFail();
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

    private function checkout(int $qty = 1): Order
    {
        app(CartService::class)->add($this->buyer, $this->variant->fresh(), $qty);

        return app(CheckoutService::class)->placeOrder(
            $this->buyer,
            $this->address,
            PaymentMethod::ManualTransfer,
        );
    }

    public function test_checkout_reservation_is_written_to_ledger_without_changing_physical_stock(): void
    {
        $stockBefore = $this->variant->stock;
        $reservedBefore = $this->variant->stock_reserved;

        $order = $this->checkout(2);

        $movement = StockMovement::query()
            ->where('reference_type', 'order')
            ->where('reference_id', $order->id)
            ->where('type', StockMovement::TYPE_RESERVATION)
            ->firstOrFail();

        $this->assertSame(0, $movement->qty_delta);
        $this->assertSame($stockBefore, $movement->stock_before);
        $this->assertSame($stockBefore, $movement->stock_after);
        $this->assertSame($reservedBefore, $movement->reserved_before);
        $this->assertSame($reservedBefore + 2, $movement->reserved_after);
        $this->assertSame($stockBefore, $this->variant->fresh()->stock);
        $this->assertSame($reservedBefore + 2, $this->variant->fresh()->stock_reserved);
    }

    public function test_payment_consumes_reservation_and_decrements_stock_once(): void
    {
        $stockBefore = $this->variant->stock;
        $reservedBefore = $this->variant->stock_reserved;

        $order = $this->checkout(1);

        app(OrderStatusService::class)->change($order, OrderStatus::Dibayar, null, 'Test bayar');

        $sale = StockMovement::query()
            ->where('reference_type', 'order')
            ->where('reference_id', $order->id)
            ->where('type', StockMovement::TYPE_SALE)
            ->firstOrFail();

        $this->assertSame(-1, $sale->qty_delta);
        $this->assertSame($stockBefore - 1, $this->variant->fresh()->stock);
        $this->assertSame($reservedBefore, $this->variant->fresh()->stock_reserved);
        $this->assertSame(1, StockMovement::query()->where('type', StockMovement::TYPE_SALE)->count());

        app(OrderStatusService::class)->change($order->fresh(), OrderStatus::Dibayar, null, 'Duplikat');

        $this->assertSame($stockBefore - 1, $this->variant->fresh()->stock);
        $this->assertSame(1, StockMovement::query()->where('type', StockMovement::TYPE_SALE)->count());
    }

    public function test_release_restores_reserved_without_touching_physical_stock(): void
    {
        $stockBefore = $this->variant->stock;
        $reservedBefore = $this->variant->stock_reserved;

        $order = $this->checkout(2);
        $reservation = $order->reservations()->firstOrFail();

        $movement = app(StockService::class)->releaseReservation(
            reservation: $reservation,
            order: $order,
            note: 'Test release',
        );

        $this->assertSame(0, $movement->qty_delta);
        $this->assertSame($stockBefore, $this->variant->fresh()->stock);
        $this->assertSame($reservedBefore, $this->variant->fresh()->stock_reserved);
        $this->assertSame(1, StockMovement::query()->where('type', StockMovement::TYPE_RELEASE)->count());
    }

    public function test_buffer_reduces_available_stock(): void
    {
        $this->variant->forceFill([
            'stock' => 5,
            'stock_reserved' => 0,
            'stock_buffer' => 2,
        ])->save();

        $this->expectException(ValidationException::class);

        app(CartService::class)->add($this->buyer, $this->variant->fresh(), 4);
    }

    public function test_adjustment_is_written_and_append_only(): void
    {
        $stockBefore = $this->variant->stock;

        $updated = app(StockService::class)->setPhysicalStock($this->variant, $stockBefore - 1);

        $movement = StockMovement::query()
            ->where('type', StockMovement::TYPE_ADJUSTMENT)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($stockBefore, $movement->stock_before);
        $this->assertSame($stockBefore - 1, $movement->stock_after);
        $this->assertSame(-1, $movement->qty_delta);
        $this->assertSame($stockBefore - 1, $updated->stock);

        $this->expectException(LogicException::class);

        $movement->update(['note' => 'Tidak boleh diubah']);
    }

    public function test_initial_stock_is_written_to_ledger(): void
    {
        $variant = $this->variant->color->variants()->create([
            'size' => '99',
            'sku' => 'TEST-INITIAL-99',
            'stock' => 0,
        ]);

        app(StockService::class)->setInitialStock($variant, 7, 'Stok awal test');

        $movement = StockMovement::query()
            ->where('variant_id', $variant->id)
            ->where('type', StockMovement::TYPE_INITIAL)
            ->firstOrFail();

        $this->assertSame(7, $variant->fresh()->stock);
        $this->assertSame(0, $movement->stock_before);
        $this->assertSame(7, $movement->stock_after);
        $this->assertSame(7, $movement->qty_delta);
    }
}

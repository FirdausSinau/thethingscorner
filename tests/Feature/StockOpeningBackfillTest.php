<?php

namespace Tests\Feature;

use App\Models\Product\ProductColor;
use App\Models\Product\ProductVariant;
use App\Models\StockMovement;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpeningBackfillTest extends TestCase
{
    use RefreshDatabase;

    public function test_backfill_creates_initial_movement_only_once(): void
    {
        $this->seed(CatalogSeeder::class);

        $variant = $this->makeVariant('99', 7, 1);

        $this->artisan('stock:backfill-opening')->assertSuccessful();

        $movement = StockMovement::query()->where('variant_id', $variant->id)->firstOrFail();

        $this->assertSame(StockMovement::TYPE_INITIAL, $movement->type);
        $this->assertSame(StockMovement::SOURCE_BACKFILL, $movement->source);
        $this->assertSame(7, $movement->qty_delta);
        $this->assertSame(0, $movement->stock_before);
        $this->assertSame(7, $movement->stock_after);
        $this->assertSame(0, $movement->reserved_before);
        $this->assertSame(1, $movement->reserved_after);
        $this->assertSame("opening:{$variant->id}", $movement->idempotency_key);

        $this->artisan('stock:backfill-opening')->assertSuccessful();

        $this->assertSame(1, StockMovement::query()->where('variant_id', $variant->id)->count());
    }

    public function test_dry_run_does_not_write_a_movement(): void
    {
        $this->seed(CatalogSeeder::class);

        $variant = $this->makeVariant('98', 3, 0);

        $this->artisan('stock:backfill-opening', ['--dry-run' => true])->assertSuccessful();

        $this->assertSame(0, StockMovement::query()->where('variant_id', $variant->id)->count());
    }

    private function makeVariant(string $size, int $stock, int $reserved): ProductVariant
    {
        $color = ProductColor::query()->firstOrFail();

        return ProductVariant::create([
            'product_color_id' => $color->id,
            'size' => $size,
            'sku' => "TEST-BACKFILL-{$size}",
            'stock' => $stock,
            'stock_reserved' => $reserved,
            'stock_buffer' => 0,
            'price' => 150000,
        ]);
    }
}

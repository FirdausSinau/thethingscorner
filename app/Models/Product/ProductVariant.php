<?php

namespace App\Models\Product;

use App\Models\CartItem;
use App\Models\OrderItem;
use App\Models\StockMovement;
use App\Models\StockReservation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_color_id', 'size', 'sku', 'stock', 'stock_reserved', 'stock_buffer', 'price'])]
class ProductVariant extends Model
{
    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'stock_reserved' => 'integer',
            'stock_buffer' => 'integer',
            'price' => 'integer',
        ];
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(ProductColor::class, 'product_color_id');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class, 'variant_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'variant_id');
    }

    public function stockReservations(): HasMany
    {
        return $this->hasMany(StockReservation::class, 'variant_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'variant_id');
    }

    protected function stockAvailable(): Attribute
    {
        return Attribute::get(fn () => max(0, $this->stock - $this->stock_reserved - $this->stock_buffer));
    }

    protected function effectivePrice(): Attribute
    {
        return Attribute::get(
            fn () => (int) ($this->price ?? $this->color->product->base_price)
        );
    }
}

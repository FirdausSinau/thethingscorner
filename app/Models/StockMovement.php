<?php

namespace App\Models;

use App\Models\Product\ProductVariant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'variant_id',
    'type',
    'source',
    'reference_type',
    'reference_id',
    'qty_delta',
    'stock_before',
    'stock_after',
    'reserved_before',
    'reserved_after',
    'actor_id',
    'idempotency_key',
    'note',
])]
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_RESERVATION = 'reservation';

    public const TYPE_RELEASE = 'release';

    public const TYPE_SALE = 'sale';

    public const TYPE_RETURN = 'return';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_IMPORT = 'import';

    public const TYPE_INITIAL = 'initial';

    public const SOURCE_WEB = 'web';

    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_SYSTEM = 'system';

    public const SOURCE_SHOPEE_CSV = 'shopee_csv';

    public const SOURCE_SEED = 'seed';

    public const SOURCE_BACKFILL = 'backfill';

    protected function casts(): array
    {
        return [
            'qty_delta' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
            'reserved_before' => 'integer',
            'reserved_after' => 'integer',
            'reference_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Stock movements bersifat append-only dan tidak boleh diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('Stock movements bersifat append-only dan tidak boleh dihapus.');
        });
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

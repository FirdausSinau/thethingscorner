<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'payment_id',
    'type',
    'amount',
    'reason',
    'evidence_path',
    'status',
    'requested_by',
    'reviewed_by',
    'processed_at',
    'provider_reference',
    'notes',
])]
class Refund extends Model
{
    public const TYPE_BEFORE_SHIPMENT = 'before_shipment';

    public const TYPE_AFTER_DELIVERY = 'after_delivery';

    public const TYPE_RETURNED = 'returned';

    public const TYPE_LOST = 'lost';

    public const STATUS_REQUESTED = 'requested';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_PROCESSED = 'processed';

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'processed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_BEFORE_SHIPMENT => 'Refund sebelum kirim',
            self::TYPE_AFTER_DELIVERY => 'Refund setelah diterima',
            self::TYPE_RETURNED => 'Refund barang retur',
            self::TYPE_LOST => 'Refund paket hilang',
            default => $this->type,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_REQUESTED => 'Diajukan',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_PROCESSED => 'Diproses',
            default => $this->status,
        };
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

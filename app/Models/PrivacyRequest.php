<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'email',
    'type',
    'details',
    'status',
    'handled_by',
    'handled_at',
    'notes',
])]
class PrivacyRequest extends Model
{
    public const TYPE_ACCESS = 'access';

    public const TYPE_CORRECTION = 'correction';

    public const TYPE_DELETION = 'deletion';

    public const TYPE_PORTABILITY = 'portability';

    public const TYPE_OBJECTION = 'objection';

    public const STATUS_REQUESTED = 'requested';

    public const STATUS_HANDLED = 'handled';

    public const STATUS_REJECTED = 'rejected';

    protected function casts(): array
    {
        return [
            'handled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_ACCESS => 'Akses data',
            self::TYPE_CORRECTION => 'Koreksi data',
            self::TYPE_DELETION => 'Penghapusan data',
            self::TYPE_PORTABILITY => 'Portabilitas data',
            self::TYPE_OBJECTION => 'Keberatan pemrosesan',
            default => $this->type,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_REQUESTED => 'Menunggu',
            self::STATUS_HANDLED => 'Selesai',
            self::STATUS_REJECTED => 'Ditolak',
            default => $this->status,
        };
    }
}

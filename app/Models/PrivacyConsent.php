<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'guest_email',
    'type',
    'version',
    'accepted_at',
    'ip_address',
    'user_agent',
])]
class PrivacyConsent extends Model
{
    public const TYPE_PRIVACY_POLICY = 'privacy_policy';

    public const TYPE_TERMS = 'terms';

    public const TYPE_MARKETING = 'marketing';

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

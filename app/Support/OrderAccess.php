<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

final class OrderAccess
{
    /**
     * Izinkan pemilik order atau guest dengan token/signed URL.
     * Mengembalikan user pemilik, atau null untuk akses guest.
     */
    public static function authorize(Request $request, Order $order): ?User
    {
        if ($user = $request->user()) {
            abort_unless($user->is_active && $user->role === UserRole::Buyer, 404);
            abort_unless($order->user_id === $user->id, 404);

            return $user;
        }

        if ($request->hasValidSignature()) {
            return null;
        }

        $token = (string) ($request->query('token') ?? $request->input('token', ''));
        $hash = $order->guest_access_token_hash;

        abort_unless(
            $token !== '' && $hash && hash_equals($hash, hash('sha256', $token)),
            404,
        );

        return null;
    }
}

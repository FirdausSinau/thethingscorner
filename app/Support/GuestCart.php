<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class GuestCart
{
    public const SESSION_KEY = 'guest_cart_id';

    public static function id(Request $request): string
    {
        $id = (string) $request->session()->get(self::SESSION_KEY, '');

        if ($id === '') {
            $id = (string) Str::uuid();
            $request->session()->put(self::SESSION_KEY, $id);
        }

        return $id;
    }
}

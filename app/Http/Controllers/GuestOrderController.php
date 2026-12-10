<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GuestOrderController extends Controller
{
    public function lookupForm(): View
    {
        return view('storefront.orders.lookup');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_code' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:150'],
        ]);

        $order = Order::query()
            ->where('order_code', $data['order_code'])
            ->whereNull('user_id')
            ->where(function ($query) use ($data): void {
                $query->where('customer_email', $data['email'])
                    ->orWhere('guest_email', $data['email']);
            })
            ->first();

        if (! $order) {
            throw ValidationException::withMessages([
                'order_code' => 'Pesanan tidak ditemukan. Periksa kode pesanan dan email.',
            ]);
        }

        return redirect()->temporarySignedRoute(
            'guest.orders.show',
            now()->addDays(30),
            ['order' => $order->order_code],
        );
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->isGuest(), 404);

        $authorized = $request->user()?->can('view', $order) ?? false;

        if (! $authorized) {
            $token = (string) $request->query('token', '');
            $hash = $order->guest_access_token_hash;

            $tokenValid = $token !== ''
                && $hash
                && hash_equals($hash, hash('sha256', $token));

            abort_unless($request->hasValidSignature() || $tokenValid, 404);
        }

        $order->load(['items', 'reservations', 'latestPayment', 'latestShipment', 'refunds', 'statusLogs.actor']);

        return view('storefront.orders.show', ['order' => $order]);
    }
}

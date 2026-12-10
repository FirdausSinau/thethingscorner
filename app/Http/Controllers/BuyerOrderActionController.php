<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\BuyerOrderActionService;
use App\Support\OrderAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BuyerOrderActionController extends Controller
{
    public function cancel(
        Request $request,
        Order $order,
        BuyerOrderActionService $actions,
    ): RedirectResponse {
        $user = OrderAccess::authorize($request, $order);

        if ($user) {
            Gate::authorize('cancel', $order);
        }

        $actions->cancel($order, $user);

        $message = 'Pesanan dibatalkan.';

        if ($order->fresh()->refunds()->exists()) {
            $message .= ' Refund masuk antrean admin.';
        }

        return back()->with('status', $message);
    }

    public function confirm(
        Request $request,
        Order $order,
        BuyerOrderActionService $actions,
    ): RedirectResponse {
        $user = OrderAccess::authorize($request, $order);

        if ($user) {
            Gate::authorize('confirm', $order);
        }

        $actions->confirm($order, $user);

        return back()->with('status', 'Terima kasih, pesanan ditandai selesai.');
    }
}

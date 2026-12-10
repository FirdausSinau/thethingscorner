<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        $this->authorizeOrder($request, $order);

        $order->load(['items', 'latestPayment', 'latestShipment', 'statusLogs.actor']);

        return view('storefront.payments.show', [
            'order' => $order,
            'payment' => $order->latestPayment,
            'token' => (string) $request->query('token', ''),
        ]);
    }

    public function create(Request $request, Order $order, PaymentService $payments): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        $payments->createForOrder($order, $order->payment_method);

        return $this->paymentRedirect($order, (string) $request->query('token', ''));
    }

    public function proof(Request $request, Order $order, PaymentService $payments): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        $request->validate([
            'proof' => ['required', 'file', 'max:2048'],
        ]);

        $payment = $order->latestPayment()
            ->where('status', PaymentStatus::Pending->value)
            ->latest()
            ->first();

        if (! $payment) {
            $payment = $payments->createForOrder($order, $order->payment_method);
        }

        $payments->attachProof($payment, $request->file('proof'));

        return $this->paymentRedirect($order, (string) $request->query('token', ''))
            ->with('status', 'Bukti transfer diunggah. Tunggu verifikasi admin.');
    }

    public function simulate(Request $request, Order $order, PaymentService $payments): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        abort_unless(config('payment.fake.enabled', false), 404);

        $payment = $order->latestPayment()->first();

        if (! $payment) {
            $payment = $payments->createForOrder($order, $order->payment_method);
        }

        abort_unless($payment->provider === 'fake', 404);

        $payments->markPaid($payment, $request->user());

        return $this->paymentRedirect($order, (string) $request->query('token', ''))
            ->with('status', 'Pembayaran fake berhasil disimulasikan.');
    }

    private function paymentRedirect(Order $order, string $token): RedirectResponse
    {
        return redirect()->route(
            'orders.payment',
            $token !== ''
                ? ['order' => $order, 'token' => $token]
                : ['order' => $order],
        );
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        if ($request->user()) {
            Gate::authorize('view', $order);

            return;
        }

        if ($request->hasValidSignature()) {
            return;
        }

        $token = (string) $request->query('token', '');
        $hash = $order->guest_access_token_hash;

        abort_unless(
            $token !== '' && $hash && hash_equals($hash, hash('sha256', $token)),
            404
        );
    }
}

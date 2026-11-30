<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function show(Request $request, Order $order, PaymentService $payments): View
    {
        $this->ensureOwner($request, $order);

        $order->load(['items', 'latestPayment']);

        $payment = $order->latestPayment;

        if (! $payment && $order->status === OrderStatus::MenungguPembayaran) {
            $payment = $payments->createForOrder($order, $order->payment_method);
        }

        return view('storefront.payments.show', [
            'order' => $order,
            'payment' => $payment,
        ]);
    }

    public function uploadProof(Request $request, Order $order, PaymentService $payments): RedirectResponse
    {
        $this->ensureOwner($request, $order);

        if ($order->status !== OrderStatus::MenungguPembayaran) {
            return back()->withErrors([
                'proof' => 'Pesanan ini tidak sedang menunggu pembayaran.',
            ]);
        }

        $data = $request->validate([
            'proof' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:'.(int) config('payment.proof.max_kb', 2048),
            ],
        ]);

        $payment = $order->payments()
            ->where('status', PaymentStatus::Pending->value)
            ->latest()
            ->first();

        if (! $payment) {
            return back()->withErrors([
                'proof' => 'Tidak ada pembayaran yang menunggu bukti transfer.',
            ]);
        }

        try {
            $payments->attachProof($payment, $data['proof']);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', 'Bukti transfer berhasil diunggah. Admin akan memverifikasi pembayaran.');
    }

    public function simulate(Request $request, Order $order, PaymentService $payments): RedirectResponse
    {
        abort_unless((bool) config('payment.fake.enabled'), 404);

        $this->ensureOwner($request, $order);

        $payment = $order->payments()
            ->where('status', PaymentStatus::Pending->value)
            ->latest()
            ->first();

        if (! $payment) {
            return back()->withErrors([
                'payment' => 'Tidak ada pembayaran yang bisa disimulasikan.',
            ]);
        }

        try {
            $payments->markPaid($payment);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()
            ->route('payments.show', ['order' => $order->order_code])
            ->with('status', 'Pembayaran simulasi berhasil. Pesanan ditandai sudah dibayar.');
    }

    private function ensureOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}

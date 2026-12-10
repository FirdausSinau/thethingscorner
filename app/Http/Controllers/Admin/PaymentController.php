<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'provider' => ['nullable', 'string', 'max:30'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $payments = Payment::query()
            ->with(['order', 'order.user'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('provider'), fn ($query) => $query->where('provider', $request->input('provider')))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.trim((string) $request->input('q')).'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('external_id', 'like', $term)
                        ->orWhereHas('order', fn ($query) => $query->where('order_code', 'like', $term));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'statuses' => PaymentStatus::cases(),
        ]);
    }

    public function show(Payment $payment): View
    {
        $payment->load(['order.items', 'order.user', 'verifier', 'rejecter', 'refunder']);

        return view('admin.payments.show', ['payment' => $payment]);
    }

    public function proof(Payment $payment)
    {
        abort_unless($payment->proof_path, 404);

        $disk = (string) config('payment.proof.disk', 'local');

        abort_unless(Storage::disk($disk)->exists($payment->proof_path), 404);

        return Storage::disk($disk)->download(
            $payment->proof_path,
            'bukti-'.$payment->external_id.'.'.pathinfo($payment->proof_path, PATHINFO_EXTENSION),
        );
    }

    public function verify(Request $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        $payments->verifyManual($payment, $request->user());

        return back()->with('status', 'Pembayaran manual diverifikasi.');
    }

    public function reject(Request $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ]);

        $payments->rejectManual($payment, $request->user(), $data['note']);

        return back()->with('status', 'Bukti transfer ditolak.');
    }
}

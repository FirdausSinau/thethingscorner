<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Refund;
use App\Services\OrderStatusService;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $byPaidDate = $request->filled('dari') || $request->filled('sampai');

        $query = Order::query()
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.trim((string) $request->input('q')).'%';

                $query->where(fn ($query) => $query
                    ->whereLike('order_code', $term)
                    ->orWhereLike('recipient', $term));
            })
            ->when($request->filled('dari'), fn ($query) => $query->where('paid_at', '>=', Carbon::parse($request->input('dari'))->startOfDay()))
            ->when($request->filled('sampai'), fn ($query) => $query->where('paid_at', '<=', Carbon::parse($request->input('sampai'))->endOfDay()));

        $sumTotal = (clone $query)->sum('total');

        $orders = $query
            ->with(['user', 'items'])
            ->when($byPaidDate, fn ($query) => $query->orderByDesc('paid_at'), fn ($query) => $query->latest())
            ->paginate(15)
            ->withQueryString();

        $counts = DB::table('orders')
            ->select('status')
            ->selectRaw('count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.orders.index', [
            'orders' => $orders,
            'counts' => $counts,
            'statuses' => OrderStatus::cases(),
            'sumTotal' => $sumTotal,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load([
            'user',
            'items',
            'reservations.variant.color.product',
            'statusLogs.actor',
            'latestShipment',
            'refunds.reviewer',
            'latestPayment',
        ]);

        return view('admin.orders.show', ['order' => $order]);
    }

    public function refund(Request $request, Order $order, RefundService $refunds): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in([
                Refund::TYPE_BEFORE_SHIPMENT,
                Refund::TYPE_AFTER_DELIVERY,
                Refund::TYPE_RETURNED,
                Refund::TYPE_LOST,
            ])],
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:1000'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'terms' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $refund = $refunds->process(
            order: $order,
            admin: $request->user(),
            type: $data['type'],
            amount: (int) $data['amount'],
            reason: $data['reason'],
            evidence: $request->file('evidence'),
            notes: $data['notes'] ?? null,
            requireTerms: true,
            termsAccepted: $request->boolean('terms'),
        );

        return back()->with('status', "Refund {$order->order_code} sebesar Rp ".number_format($refund->amount, 0, ',', '.').' diproses.');
    }

    public function refundEvidence(Request $request, Order $order, Refund $refund)
    {
        abort_unless($request->user()->isAdminMaster(), 403);
        abort_unless($refund->order_id === $order->id, 404);
        abort_unless($refund->evidence_path, 404);

        $disk = (string) config('refund.evidence_disk', 'local');

        abort_unless(Storage::disk($disk)->exists($refund->evidence_path), 404);

        return Storage::disk($disk)->download(
            $refund->evidence_path,
            'bukti-refund-'.$refund->id.'.'.pathinfo($refund->evidence_path, PATHINFO_EXTENSION),
        );
    }

    public function approveRefund(Request $request, Order $order, Refund $refund, RefundService $refunds): RedirectResponse
    {
        abort_unless($refund->order_id === $order->id, 404);

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $refunds->approve($refund, $request->user(), $data['notes'] ?? null);

        return back()->with('status', 'Refund disetujui dan diproses.');
    }

    public function rejectRefund(Request $request, Order $order, Refund $refund, RefundService $refunds): RedirectResponse
    {
        abort_unless($refund->order_id === $order->id, 404);

        $data = $request->validate([
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        $refunds->reject($refund, $request->user(), $data['notes']);

        return back()->with('status', 'Pengajuan refund ditolak.');
    }

    public function updateStatus(Request $request, Order $order, OrderStatusService $service): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        $status = OrderStatus::from($data['status']);
        $this->ensurePaymentVerified($order, $status);
        $service->change($order, $status, $request->user());

        return back()->with('status', "Status {$order->order_code} diubah menjadi {$status->label()}.");
    }

    public function bulkStatus(Request $request, OrderStatusService $service): RedirectResponse
    {
        $data = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ], [
            'order_ids.required' => 'Pilih minimal satu pesanan dulu.',
            'order_ids.min' => 'Pilih minimal satu pesanan dulu.',
            'status.required' => 'Pilih status tujuan.',
        ]);

        $status = OrderStatus::from($data['status']);
        $changed = 0;
        $failed = [];

        foreach (Order::query()->whereIn('id', $data['order_ids'])->get() as $order) {
            try {
                $this->ensurePaymentVerified($order, $status);
                $service->change($order, $status, $request->user());
                $changed++;
            } catch (ValidationException $exception) {
                $failed[] = collect($exception->errors())->flatten()->first();
            }
        }

        return back()
            ->with('status', "{$changed} pesanan diubah menjadi {$status->label()}.")
            ->withErrors($failed ? ['bulk' => $failed] : []);
    }

    /**
     * Admin tidak boleh menandai pesanan dibayar tanpa record pembayaran yang sudah lunas.
     * Pembayaran manual tetap harus lewat verifikasi bukti transfer.
     */
    private function ensurePaymentVerified(Order $order, OrderStatus $status): void
    {
        if ($status !== OrderStatus::Dibayar) {
            return;
        }

        $hasPaidPayment = $order->payments()
            ->where('status', PaymentStatus::Paid->value)
            ->exists();

        if ($hasPaidPayment) {
            return;
        }

        throw ValidationException::withMessages([
            'status' => "Pembayaran {$order->order_code} belum diverifikasi. Verifikasi pembayaran dulu sebelum menandai pesanan dibayar.",
        ]);
    }
}

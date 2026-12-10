<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\RefundService;
use App\Support\OrderAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class RefundRequestController extends Controller
{
    public function create(Request $request, Order $order): View|RedirectResponse
    {
        OrderAccess::authorize($request, $order);

        $type = $this->typeFor($order);
        $payment = $this->paidPayment($order);

        if (! $type || ! $payment) {
            abort(403, 'Refund belum tersedia untuk pesanan ini.');
        }

        if ($order->refunds()->whereIn('status', [
            Refund::STATUS_REQUESTED,
            Refund::STATUS_APPROVED,
            Refund::STATUS_PROCESSED,
        ])->exists()) {
            return redirect($this->orderUrl($request, $order))
                ->with('status', 'Pesanan ini masih punya refund aktif.');
        }

        $urls = $this->urls($request, $order);

        return view('storefront.orders.refund', [
            'order' => $order,
            'type' => $type,
            'typeLabel' => $this->typeLabel($type),
            'payment' => $payment,
            'actionUrl' => $urls['action'],
            'backUrl' => $urls['back'],
        ]);
    }

    public function store(Request $request, Order $order, RefundService $refunds): RedirectResponse
    {
        $user = OrderAccess::authorize($request, $order);

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:1000'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'terms' => ['nullable', 'boolean'],
        ]);

        $type = $this->typeFor($order);
        $payment = $this->paidPayment($order);

        if (! $type || ! $payment) {
            abort(403, 'Refund belum tersedia untuk pesanan ini.');
        }

        $refunds->request(
            order: $order,
            requester: $user,
            type: $type,
            amount: (int) $data['amount'],
            reason: $data['reason'],
            evidence: $request->file('evidence'),
            termsAccepted: $request->boolean('terms'),
        );

        return redirect($this->orderUrl($request, $order))
            ->with('status', 'Pengajuan refund dikirim. Admin Master akan memeriksa.');
    }

    private function typeFor(Order $order): ?string
    {
        $shipment = $order->latestShipment;

        if ($shipment?->status === ShipmentStatus::Lost) {
            return Refund::TYPE_LOST;
        }

        if ($shipment?->status === ShipmentStatus::Returned) {
            return Refund::TYPE_RETURNED;
        }

        if ($order->status === OrderStatus::Selesai) {
            return Refund::TYPE_AFTER_DELIVERY;
        }

        if (in_array($order->status, [OrderStatus::Dibayar, OrderStatus::Dikemas, OrderStatus::Dipending], true)) {
            return Refund::TYPE_BEFORE_SHIPMENT;
        }

        return null;
    }

    private function typeLabel(string $type): string
    {
        return match ($type) {
            Refund::TYPE_BEFORE_SHIPMENT => 'Refund sebelum kirim',
            Refund::TYPE_AFTER_DELIVERY => 'Refund setelah diterima',
            Refund::TYPE_RETURNED => 'Refund barang retur',
            Refund::TYPE_LOST => 'Refund paket hilang',
            default => 'Refund',
        };
    }

    private function paidPayment(Order $order): ?Payment
    {
        return $order->payments()
            ->where('status', PaymentStatus::Paid->value)
            ->latest('id')
            ->first();
    }

    /**
     * @return array{action:string,back:string}
     */
    private function urls(Request $request, Order $order): array
    {
        $token = (string) ($request->query('token') ?? $request->input('token', ''));

        $url = function (string $name) use ($order, $token): string {
            if (! $order->isGuest()) {
                return route($name, ['order' => $order->order_code]);
            }

            if ($token !== '') {
                return route($name, ['order' => $order->order_code, 'token' => $token]);
            }

            return URL::temporarySignedRoute(
                $name,
                now()->addDays(30),
                ['order' => $order->order_code],
            );
        };

        return [
            'action' => $url('orders.refund.store'),
            'back' => $url($order->isGuest() ? 'guest.orders.show' : 'orders.show'),
        ];
    }

    private function orderUrl(Request $request, Order $order): string
    {
        return $this->urls($request, $order)['back'];
    }
}

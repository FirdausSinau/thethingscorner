@php
    $isAdmin = auth()->check() && auth()->user()->can('manage-orders');
    $shipmentStatus = $order->latestShipment?->status;
    $blockingRefund = $order->refunds
        ->whereIn('status', [
            \App\Models\Refund::STATUS_REQUESTED,
            \App\Models\Refund::STATUS_APPROVED,
            \App\Models\Refund::STATUS_PROCESSED,
        ])
        ->isNotEmpty();
    $canCancel = ! $isAdmin
        && ! $blockingRefund
        && in_array($order->status, [\App\Enums\OrderStatus::MenungguPembayaran, \App\Enums\OrderStatus::Dibayar], true);
    $canConfirm = ! $isAdmin
        && $order->status === \App\Enums\OrderStatus::Dikirim
        && ! in_array($shipmentStatus, [\App\Enums\ShipmentStatus::Returned, \App\Enums\ShipmentStatus::Lost, \App\Enums\ShipmentStatus::Exception], true);
    $canRefund = ! $isAdmin
        && $order->latestPayment?->status === \App\Enums\PaymentStatus::Paid
        && ! $blockingRefund
        && (
            in_array($order->status, [\App\Enums\OrderStatus::Dibayar, \App\Enums\OrderStatus::Dikemas, \App\Enums\OrderStatus::Dipending, \App\Enums\OrderStatus::Selesai], true)
            || in_array($shipmentStatus, [\App\Enums\ShipmentStatus::Returned, \App\Enums\ShipmentStatus::Lost], true)
        );
    $token = (string) request('token', '');

    $actionUrl = function (string $name) use ($order, $token): string {
        if (! $order->isGuest()) {
            return route($name, ['order' => $order->order_code]);
        }

        if ($token !== '') {
            return route($name, ['order' => $order->order_code, 'token' => $token]);
        }

        return \Illuminate\Support\Facades\URL::temporarySignedRoute(
            $name,
            now()->addDays(30),
            ['order' => $order->order_code],
        );
    };
@endphp

@if ($canCancel || $canConfirm || $canRefund)
    <div class="mt-6 flex flex-wrap gap-3">
        @if ($canCancel)
            <form method="POST" action="{{ $actionUrl('orders.cancel') }}"
                  onsubmit="return confirm('Batalkan pesanan ini?')">
                @csrf
                <button type="submit"
                        class="min-h-11 rounded-xl border border-danger/30 bg-danger/5 px-5 py-2.5 text-sm font-semibold text-danger transition hover:bg-danger/10">
                    Batalkan pesanan
                </button>
            </form>
        @endif

        @if ($canConfirm)
            <form method="POST" action="{{ $actionUrl('orders.confirm') }}"
                  onsubmit="return confirm('Konfirmasi bahwa pesanan sudah diterima?')">
                @csrf
                <button type="submit"
                        class="min-h-11 rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-primary-dark">
                    Pesanan diterima
                </button>
            </form>
        @endif

        @if ($canRefund)
            <a href="{{ $actionUrl('orders.refund.create') }}"
               class="inline-flex min-h-11 items-center rounded-xl border border-border bg-surface px-5 py-2.5 text-sm font-semibold text-primary-dark transition hover:border-primary/30">
                Ajukan refund
            </a>
        @endif
    </div>
@endif

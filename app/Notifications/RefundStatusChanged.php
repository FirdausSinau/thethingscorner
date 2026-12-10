<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Refund;
use Illuminate\Notifications\Notification;

class RefundStatusChanged extends Notification
{
    public function __construct(
        public Order $order,
        public Refund $refund,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $approved = $this->refund->status === Refund::STATUS_PROCESSED;

        return [
            'order_id' => $this->order->id,
            'order_code' => $this->order->order_code,
            'refund_id' => $this->refund->id,
            'status' => $this->refund->status,
            'title' => $approved ? 'Refund disetujui' : 'Refund ditolak',
            'body' => $approved
                ? "Refund untuk pesanan {$this->order->order_code} sudah diproses."
                : "Refund untuk pesanan {$this->order->order_code} ditolak. Lihat catatan admin.",
            'url' => route('orders.show', ['order' => $this->order->order_code]),
        ];
    }
}

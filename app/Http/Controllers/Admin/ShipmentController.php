<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Shipping\TrackingEvent;
use App\Services\ShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ShipmentController extends Controller
{
    public function store(Request $request, Order $order, ShippingService $shipping): RedirectResponse
    {
        $data = $request->validate([
            'courier' => ['required', 'string', 'max:30'],
            'service' => ['required', 'string', 'max:30'],
            'weight_grams' => ['nullable', 'integer', 'min:1'],
            'cost' => ['nullable', 'integer', 'min:0'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'provider_reference' => ['nullable', 'string', 'max:150'],
        ]);

        $shipment = $shipping->createForOrder(
            order: $order,
            courier: $data['courier'],
            service: $data['service'],
            weightGrams: (int) ($data['weight_grams'] ?? $shipping->weightFor($order)),
            cost: (int) ($data['cost'] ?? $order->shipping_cost),
            trackingNumber: $data['tracking_number'] ?? null,
            providerReference: $data['provider_reference'] ?? null,
        );

        return back()->with('status', "Shipment {$shipment->courier} {$shipment->service} dibuat.");
    }

    public function tracking(Request $request, Shipment $shipment, ShippingService $shipping): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([
                ShipmentStatus::Pickup->value,
                ShipmentStatus::InTransit->value,
                ShipmentStatus::Delivered->value,
                ShipmentStatus::Exception->value,
            ])],
            'description' => ['nullable', 'string', 'max:255'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        $status = ShipmentStatus::from($data['status']);

        $shipping->updateTracking($shipment, new TrackingEvent(
            trackingNumber: (string) $shipment->tracking_number,
            status: $status,
            description: trim((string) ($data['description'] ?? '')) ?: $status->label(),
            occurredAt: isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : now(),
        ));

        return back()->with('status', "Status pengiriman diubah menjadi {$status->label()}.");
    }

    public function lost(Request $request, Shipment $shipment, ShippingService $shipping): RedirectResponse
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        $shipping->updateTracking($shipment, new TrackingEvent(
            trackingNumber: (string) $shipment->tracking_number,
            status: ShipmentStatus::Lost,
            description: $data['description'],
            occurredAt: isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : now(),
        ));

        return back()->with('status', 'Paket ditandai hilang. Refund wajib diproses tanpa mengembalikan stok.');
    }

    public function returned(Request $request, Shipment $shipment, ShippingService $shipping): RedirectResponse
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        $shipping->updateTracking($shipment, new TrackingEvent(
            trackingNumber: (string) $shipment->tracking_number,
            status: ShipmentStatus::Returned,
            description: $data['description'],
            occurredAt: isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : now(),
        ));

        return back()->with('status', 'Paket ditandai kembali ke toko. Stok bisa dikembalikan lewat refund retur.');
    }
}

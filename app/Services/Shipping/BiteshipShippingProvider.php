<?php

namespace App\Services\Shipping;

use App\Enums\ShipmentStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Adapter Biteship. Aktif lewat SHIPPING_DRIVER=biteship setelah
 * BITESHIP_API_KEY dan origin area tersedia.
 */
class BiteshipShippingProvider implements ShippingProvider
{
    public function name(): string
    {
        return 'biteship';
    }

    public function rates(ShippingRateRequest $request): array
    {
        if ($request->weightGrams < 1) {
            throw new InvalidArgumentException('Berat pengiriman harus lebih dari 0 gram.');
        }

        $payload = [
            'couriers' => $this->couriers($request->courier),
            'items' => [$this->rateItem($request->weightGrams)],
        ];

        $originAreaId = (string) config('services.shipping.biteship.origin_area_id', '');
        $originPostal = (string) config('shipping.origin.postal_code', '');

        if ($originAreaId !== '') {
            $payload['origin_area_id'] = $originAreaId;
        } elseif ($originPostal !== '') {
            $payload['origin_postal_code'] = (int) $originPostal;
        } else {
            throw new InvalidArgumentException('Origin Biteship belum diatur.');
        }

        $payload['destination_postal_code'] = (int) $request->destinationPostalCode;

        $response = $this->client()->post('/v1/rates/couriers', $payload);

        if ($response->failed()) {
            throw new InvalidArgumentException($this->errorMessage($response->json()));
        }

        $pricing = $response->json('pricing', []);

        if (! is_array($pricing) || $pricing === []) {
            throw new InvalidArgumentException('Biteship tidak mengembalikan tarif.');
        }

        $rates = [];

        foreach ($pricing as $price) {
            if (! is_array($price)) {
                continue;
            }

            $courier = (string) ($price['courier_code'] ?? $price['company'] ?? '');
            $service = (string) ($price['courier_service_code'] ?? $price['type'] ?? '');

            if ($courier === '' || $service === '') {
                continue;
            }

            $rates[] = new ShippingRate(
                courier: $courier,
                service: $service,
                description: (string) ($price['courier_service_name'] ?? $price['description'] ?? 'Reguler'),
                cost: (int) ($price['price'] ?? 0),
                estimatedDays: (string) ($price['duration'] ?? $price['shipment_duration_range'] ?? ''),
            );
        }

        if ($rates === []) {
            throw new InvalidArgumentException('Biteship tidak mengembalikan layanan yang valid.');
        }

        return $rates;
    }

    public function createShipment(ShipmentRequest $request): ShipmentResult
    {
        $order = $request->order->loadMissing('items.variant.color.product');

        $response = $this->client()->post('/v1/orders', [
            'shipper_contact_name' => (string) config('shipping.biteship.shipper_name', 'Thethingscorner'),
            'shipper_contact_phone' => (string) config('shipping.biteship.shipper_phone', ''),
            'shipper_contact_email' => (string) config('shipping.biteship.shipper_email', ''),
            'shipper_organization' => (string) config('shipping.biteship.shipper_organization', 'Thethingscorner'),
            'origin_contact_name' => (string) config('shipping.biteship.origin_contact_name', 'Thethingscorner'),
            'origin_contact_phone' => (string) config('shipping.biteship.origin_phone', ''),
            'origin_address' => (string) config('shipping.biteship.origin_address', ''),
            'origin_postal_code' => (int) config('shipping.origin.postal_code', 0),
            'origin_area_id' => (string) config('services.shipping.biteship.origin_area_id', ''),
            'destination_contact_name' => $order->recipient,
            'destination_contact_phone' => $order->phone,
            'destination_contact_email' => $order->customer_email ?? $order->guest_email ?? '',
            'destination_address' => trim($order->address.', '.$order->city),
            'destination_postal_code' => (int) $order->postal_code,
            'courier_company' => strtolower($request->courier),
            'courier_type' => strtolower($request->service),
            'delivery_type' => 'now',
            'order_note' => 'Pesanan '.$order->order_code,
            'reference_id' => $order->order_code,
            'metadata' => ['order_code' => $order->order_code],
            'items' => $this->orderItems($order),
        ]);

        if ($response->failed()) {
            throw ValidationException::withMessages([
                'shipping' => 'Gagal membuat shipment Biteship: '.$this->errorMessage($response->json()),
            ]);
        }

        $reference = trim((string) $response->json('id', ''));
        $trackingNumber = trim((string) $response->json('courier.waybill_id', ''));

        if ($reference === '') {
            throw ValidationException::withMessages([
                'shipping' => 'Respons Biteship tidak berisi ID order.',
            ]);
        }

        if ($trackingNumber === '') {
            $trackingNumber = 'BITESHIP-'.$order->order_code;
        }

        return new ShipmentResult(
            provider: $this->name(),
            reference: $reference,
            trackingNumber: $trackingNumber,
            status: $this->mapStatus((string) $response->json('status', 'confirmed')),
            raw: [
                'order_code' => $order->order_code,
                'biteship_order_id' => $reference,
                'waybill_id' => $trackingNumber,
            ],
        );
    }

    public function verifyWebhook(Request $request): void
    {
        $header = (string) config('services.shipping.biteship.webhook_signature_key', 'X-Biteship-Signature');
        $secret = (string) config('services.shipping.biteship.webhook_signature_secret', '');

        if ($secret === '') {
            throw new InvalidArgumentException('BITESHIP_WEBHOOK_SIGNATURE_SECRET belum diatur.');
        }

        $signature = (string) $request->header($header, '');

        if ($signature === '' || ! hash_equals($secret, $signature)) {
            throw new InvalidArgumentException('Signature webhook Biteship tidak valid.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function parseTrackingCallback(array $payload): TrackingEvent
    {
        $trackingNumber = trim((string) (
            $payload['courier_waybill_id']
            ?? $payload['courier_tracking_id']
            ?? ''
        ));

        if ($trackingNumber === '') {
            throw new InvalidArgumentException('courier_waybill_id Biteship wajib diisi.');
        }

        $rawStatus = (string) ($payload['status'] ?? '');
        $status = $this->mapStatus($rawStatus);

        $occurredAt = isset($payload['updated_at'])
            ? CarbonImmutable::parse((string) $payload['updated_at'])
            : CarbonImmutable::now();

        $eventId = (string) ($payload['order_id'] ?? $trackingNumber);

        return new TrackingEvent(
            trackingNumber: $trackingNumber,
            status: $status,
            description: (string) ($payload['note'] ?? $payload['event'] ?? $status->label()),
            occurredAt: $occurredAt,
            raw: $payload,
            eventId: $eventId.':'.$status->value,
        );
    }

    private function client(): PendingRequest
    {
        $apiKey = (string) config('services.shipping.biteship.api_key', '');

        if ($apiKey === '') {
            throw ValidationException::withMessages([
                'shipping' => 'BITESHIP_API_KEY belum diatur.',
            ]);
        }

        return Http::baseUrl((string) config('services.shipping.biteship.base_url', 'https://api.biteship.com'))
            ->withHeaders(['Authorization' => $apiKey])
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }

    private function couriers(?string $courier): string
    {
        if ($courier !== null && trim($courier) !== '') {
            return strtolower(trim($courier));
        }

        return (string) config('services.shipping.biteship.couriers', 'jne,sicepat,anteraja');
    }

    /**
     * @return array<string, mixed>
     */
    private function rateItem(int $weightGrams): array
    {
        return [
            'name' => 'Paket',
            'description' => 'Paket Thethingscorner',
            'value' => (int) config('shipping.biteship.default_item_value', 100000),
            'quantity' => 1,
            'weight' => $weightGrams,
            'length' => (int) config('shipping.biteship.default_length_cm', 30),
            'width' => (int) config('shipping.biteship.default_width_cm', 20),
            'height' => (int) config('shipping.biteship.default_height_cm', 10),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function orderItems(Order $order): array
    {
        return $order->items->map(function ($item): array {
            $product = $item->variant?->color?->product;
            $weight = max(1, (int) ($product?->weight_grams ?? 1000));

            return [
                'name' => mb_substr($item->product_name.' '.$item->color.' '.$item->size, 0, 100),
                'description' => 'Sepatu',
                'value' => (int) $item->price,
                'quantity' => (int) $item->qty,
                'weight' => $weight,
                'length' => (int) config('shipping.biteship.default_length_cm', 30),
                'width' => (int) config('shipping.biteship.default_width_cm', 20),
                'height' => (int) config('shipping.biteship.default_height_cm', 10),
            ];
        })->values()->all();
    }

    private function mapStatus(string $status): ShipmentStatus
    {
        return match (strtolower(trim($status))) {
            'confirmed', 'allocated', 'pending' => ShipmentStatus::Pending,
            'picking_up', 'picked', 'pickup' => ShipmentStatus::Pickup,
            'dropping_off', 'in_transit' => ShipmentStatus::InTransit,
            'delivered' => ShipmentStatus::Delivered,
            'returned', 'returned_to_origin' => ShipmentStatus::Returned,
            'lost' => ShipmentStatus::Lost,
            'rejected', 'cancelled', 'canceled', 'disposed', 'exception' => ShipmentStatus::Exception,
            default => throw new InvalidArgumentException("Status Biteship tidak dikenal: {$status}."),
        };
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    private function errorMessage(?array $body): string
    {
        $message = $body['error'] ?? $body['message'] ?? null;

        return is_string($message) && $message !== ''
            ? $message
            : 'respons provider tidak valid.';
    }
}

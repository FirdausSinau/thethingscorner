<?php

namespace App\Services\Shipping;

use Illuminate\Http\Request;

interface ShippingProvider
{
    public function name(): string;

    /**
     * @return array<int, ShippingRate>
     */
    public function rates(ShippingRateRequest $request): array;

    public function createShipment(ShipmentRequest $request): ShipmentResult;

    public function verifyWebhook(Request $request): void;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function parseTrackingCallback(array $payload): TrackingEvent;
}

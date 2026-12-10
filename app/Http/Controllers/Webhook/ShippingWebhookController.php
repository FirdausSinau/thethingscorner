<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\IntegrationLog;
use App\Models\Shipment;
use App\Models\WebhookEvent;
use App\Services\Shipping\ShippingProvider;
use App\Services\ShippingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class ShippingWebhookController extends Controller
{
    public function handle(
        Request $request,
        string $provider,
        ShippingProvider $providerAdapter,
        ShippingService $shipping,
    ): JsonResponse {
        if ($provider !== $providerAdapter->name()) {
            return response()->json(['message' => 'Provider tidak didukung.'], 404);
        }

        if ($provider === 'fake' && ! config('shipping.fake.enabled', false)) {
            return response()->json(['message' => 'Fake shipping provider dinonaktifkan.'], 404);
        }

        try {
            $providerAdapter->verifyWebhook($request);
        } catch (InvalidArgumentException $e) {
            IntegrationLog::create([
                'provider' => $provider,
                'type' => 'shipping',
                'event' => 'callback.invalid',
                'external_id' => $request->input('courier_waybill_id'),
                'status' => IntegrationLog::STATUS_FAILED,
                'payload' => ['keys' => array_keys($request->all())],
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 401);
        }

        // Biteship mengirim POST kosong untuk verifikasi saat webhook didaftarkan.
        if ($request->all() === []) {
            return response()->json(['status' => 'ok', 'message' => 'Webhook verified.']);
        }

        try {
            $event = $providerAdapter->parseTrackingCallback($request->all());

            $shipment = Shipment::query()
                ->where('tracking_number', $event->trackingNumber)
                ->first();

            if (! $shipment) {
                return response()->json(['message' => 'Nomor resi tidak dikenal.'], 404);
            }

            $eventId = $event->eventId !== ''
                ? $event->eventId
                : $event->trackingNumber.':'.$event->status->value;

            $record = $this->claimEvent(
                provider: $provider,
                eventId: $eventId,
                payloadHash: hash('sha256', json_encode($request->all()) ?: ''),
            );

            if ($record === null) {
                return response()->json([
                    'status' => 'ok',
                    'provider' => $provider,
                    'duplicate' => true,
                    'tracking_number' => $event->trackingNumber,
                ]);
            }

            $shipping->updateTracking($shipment, $event);

            $record->update([
                'status' => WebhookEvent::STATUS_PROCESSED,
                'processed_at' => now(),
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        } catch (InvalidArgumentException $e) {
            IntegrationLog::create([
                'provider' => $provider,
                'type' => 'shipping',
                'event' => 'callback.invalid',
                'external_id' => $request->input('courier_waybill_id'),
                'status' => IntegrationLog::STATUS_FAILED,
                'payload' => ['keys' => array_keys($request->all())],
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (Throwable $e) {
            if (isset($record)) {
                $record->update([
                    'status' => WebhookEvent::STATUS_FAILED,
                    'processed_at' => now(),
                ]);
            }

            IntegrationLog::create([
                'provider' => $provider,
                'type' => 'shipping',
                'event' => 'callback.error',
                'external_id' => $request->input('courier_waybill_id'),
                'status' => IntegrationLog::STATUS_FAILED,
                'payload' => ['keys' => array_keys($request->all())],
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }

        return response()->json([
            'status' => 'ok',
            'provider' => $provider,
            'tracking_number' => $shipment->tracking_number,
            'shipment_status' => $shipment->fresh()->status->value,
            'order_status' => $shipment->order?->fresh()->status->value,
        ]);
    }

    private function claimEvent(string $provider, string $eventId, string $payloadHash): ?WebhookEvent
    {
        try {
            return WebhookEvent::create([
                'provider' => $provider,
                'event_id' => $eventId,
                'type' => 'shipping',
                'payload_hash' => $payloadHash,
                'status' => WebhookEvent::STATUS_RECEIVED,
            ]);
        } catch (UniqueConstraintViolationException) {
            $existing = WebhookEvent::query()
                ->where('provider', $provider)
                ->where('event_id', $eventId)
                ->first();

            if (! $existing) {
                return null;
            }

            IntegrationLog::create([
                'provider' => $provider,
                'type' => 'shipping',
                'event' => 'webhook.duplicate',
                'external_id' => $eventId,
                'status' => IntegrationLog::STATUS_IGNORED,
                'payload' => ['event_id' => $eventId],
            ]);

            if ($existing->status === WebhookEvent::STATUS_PROCESSED) {
                return null;
            }

            if ($existing->status === WebhookEvent::STATUS_FAILED) {
                $existing->update([
                    'status' => WebhookEvent::STATUS_RECEIVED,
                    'payload_hash' => $payloadHash,
                    'processed_at' => null,
                ]);

                return $existing;
            }

            return null;
        }
    }
}

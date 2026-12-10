<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\IntegrationLog;
use App\Models\WebhookEvent;
use App\Services\Payment\PaymentGateway;
use App\Services\PaymentService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class PaymentWebhookController extends Controller
{
    public function handle(
        Request $request,
        string $provider,
        PaymentGateway $gateway,
        PaymentService $payments,
    ): JsonResponse {
        if ($provider !== $gateway->name()) {
            return response()->json(['message' => 'Provider tidak didukung.'], 404);
        }

        if ($provider === 'fake' && ! config('payment.fake.enabled', false)) {
            return response()->json(['message' => 'Fake gateway dinonaktifkan.'], 404);
        }

        try {
            $event = $gateway->verifyCallback($request);
        } catch (InvalidArgumentException $e) {
            IntegrationLog::create([
                'provider' => $provider,
                'type' => 'payment',
                'event' => 'callback.invalid',
                'external_id' => $request->input('external_id') ?? $request->input('order_id'),
                'status' => IntegrationLog::STATUS_FAILED,
                'payload' => ['keys' => array_keys($request->all())],
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 401);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        $payloadHash = hash('sha256', json_encode($request->all()) ?: '');
        $eventId = $event->eventId !== ''
            ? $event->eventId
            : $event->externalId.':'.$event->status->value;

        $record = $this->claimEvent($provider, $eventId, $payloadHash);

        if ($record === null) {
            return response()->json([
                'status' => 'ok',
                'provider' => $provider,
                'duplicate' => true,
                'external_id' => $event->externalId,
            ]);
        }

        try {
            $payment = $payments->handleCallback($event);
        } catch (ValidationException $e) {
            $record->update([
                'status' => WebhookEvent::STATUS_FAILED,
                'processed_at' => now(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        } catch (Throwable $e) {
            $record->update([
                'status' => WebhookEvent::STATUS_FAILED,
                'processed_at' => now(),
            ]);

            IntegrationLog::create([
                'provider' => $provider,
                'type' => 'payment',
                'event' => 'callback.error',
                'external_id' => $event->externalId,
                'status' => IntegrationLog::STATUS_FAILED,
                'payload' => ['event_id' => $eventId],
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }

        $record->update([
            'status' => WebhookEvent::STATUS_PROCESSED,
            'processed_at' => now(),
        ]);

        return response()->json([
            'status' => 'ok',
            'provider' => $provider,
            'external_id' => $payment->external_id,
            'payment_status' => $payment->status->value,
            'order_status' => $payment->order?->status->value,
        ]);
    }

    /**
     * Klaim event supaya provider yang mengirim ulang tidak memproses
     * pembayaran dua kali. Mengembalikan null bila event sudah selesai.
     */
    private function claimEvent(string $provider, string $eventId, string $payloadHash): ?WebhookEvent
    {
        try {
            return WebhookEvent::create([
                'provider' => $provider,
                'event_id' => $eventId,
                'type' => 'payment',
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
                'type' => 'payment',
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

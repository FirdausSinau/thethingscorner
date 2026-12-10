<?php

namespace App\Services\Payment;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Adapter Midtrans Snap.
 *
 * Fase 1 memakai sandbox. Driver baru aktif kalau MIDTRANS_SERVER_KEY
 * dan MIDTRANS_CLIENT_KEY tersedia lewat .env.
 */
class MidtransPaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'midtrans';
    }

    public function create(Order $order, PaymentMethod $method, ?string $externalId = null): PaymentInstruction
    {
        $externalId = $externalId ?? 'MIDTRANS-'.$order->order_code;

        $response = $this->client()->post($this->snapUrl(), [
            'transaction_details' => [
                'order_id' => $externalId,
                'gross_amount' => (int) $order->total,
            ],
            'customer_details' => $this->customerDetails($order),
            'item_details' => $this->itemDetails($order),
            'enabled_payments' => $this->enabledPayments($method),
            'expiry' => [
                'unit' => 'minutes',
                'duration' => max(1, intdiv($method->reservationSeconds(), 60)),
            ],
        ]);

        if ($response->failed()) {
            throw ValidationException::withMessages([
                'payment' => 'Gagal membuat transaksi Midtrans: '.$this->errorMessage($response->json()),
            ]);
        }

        $token = trim((string) $response->json('token', ''));
        $redirectUrl = trim((string) $response->json('redirect_url', ''));

        if ($token === '' || $redirectUrl === '') {
            throw ValidationException::withMessages([
                'payment' => 'Respons Midtrans tidak berisi token pembayaran.',
            ]);
        }

        return new PaymentInstruction(
            provider: $this->name(),
            externalId: $externalId,
            method: $method,
            amount: (int) $order->total,
            expiresAt: now()->addSeconds($method->reservationSeconds()),
            code: $token,
            instructions: 'Selesaikan pembayaran melalui halaman Midtrans.',
            metadata: [
                'order_code' => $order->order_code,
                'token' => $token,
                'redirect_url' => $redirectUrl,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function parseCallback(array $payload): PaymentEvent
    {
        $externalId = trim((string) ($payload['order_id'] ?? ''));

        if ($externalId === '') {
            throw new InvalidArgumentException('order_id Midtrans wajib diisi.');
        }

        $status = $this->mapStatus(
            (string) ($payload['transaction_status'] ?? ''),
            (string) ($payload['fraud_status'] ?? ''),
        );

        $amount = $this->parseAmount($payload['gross_amount'] ?? null);

        $eventId = trim((string) ($payload['transaction_id'] ?? ''));

        if ($eventId === '') {
            $eventId = $externalId.':'.(string) ($payload['status_code'] ?? '');
        }

        return new PaymentEvent(
            provider: $this->name(),
            externalId: $externalId,
            status: $status,
            amount: $amount,
            raw: $payload,
            eventId: $eventId.':'.$status->value,
        );
    }

    public function verifyCallback(Request $request): PaymentEvent
    {
        $payload = $request->all();

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '') {
            throw new InvalidArgumentException('Payload notifikasi Midtrans tidak lengkap.');
        }

        $serverKey = (string) config('services.payment.midtrans.server_key', '');

        if ($serverKey === '') {
            throw new InvalidArgumentException('MIDTRANS_SERVER_KEY belum diatur.');
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        if (! hash_equals($expected, $signature)) {
            throw new InvalidArgumentException('Signature notifikasi Midtrans tidak valid.');
        }

        return $this->parseCallback($payload);
    }

    private function client(): PendingRequest
    {
        $serverKey = (string) config('services.payment.midtrans.server_key', '');

        if ($serverKey === '') {
            throw ValidationException::withMessages([
                'payment' => 'MIDTRANS_SERVER_KEY belum diatur.',
            ]);
        }

        return Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }

    private function snapUrl(): string
    {
        $production = filter_var(
            config('services.payment.midtrans.is_production', false),
            FILTER_VALIDATE_BOOL,
        );

        return $production
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    /**
     * @return array<string, mixed>
     */
    private function customerDetails(Order $order): array
    {
        return array_filter([
            'first_name' => $order->recipient,
            'email' => $order->user?->email ?? $order->guest_email,
            'phone' => $order->phone,
            'shipping_address' => [
                'first_name' => $order->recipient,
                'phone' => $order->phone,
                'address' => $order->address,
                'city' => $order->city,
                'postal_code' => $order->postal_code,
                'country_code' => 'IDN',
            ],
        ], fn ($value): bool => $value !== null && $value !== '');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function itemDetails(Order $order): array
    {
        $items = $order->items->map(fn ($item): array => [
            'id' => (string) $item->product_variant_id,
            'price' => (int) $item->price,
            'quantity' => (int) $item->qty,
            'name' => mb_substr($item->product_name.' '.$item->color.' '.$item->size, 0, 50),
        ])->values()->all();

        if ((int) $order->shipping_cost > 0) {
            $items[] = [
                'id' => 'SHIPPING',
                'price' => (int) $order->shipping_cost,
                'quantity' => 1,
                'name' => 'Ongkos kirim',
            ];
        }

        return $items;
    }

    /**
     * @return array<int, string>
     */
    private function enabledPayments(PaymentMethod $method): array
    {
        return match ($method) {
            PaymentMethod::Qris => ['other_qris'],
            PaymentMethod::Va => ['bca_va', 'bni_va', 'bri_va', 'permata_va', 'cimb_va'],
            PaymentMethod::Ewallet => ['gopay', 'shopeepay'],
            PaymentMethod::ManualTransfer => [],
        };
    }

    private function mapStatus(string $transactionStatus, string $fraudStatus): PaymentStatus
    {
        $status = strtolower(trim($transactionStatus));
        $fraud = strtolower(trim($fraudStatus));

        return match ($status) {
            'capture' => $fraud === 'challenge' ? PaymentStatus::Pending : PaymentStatus::Paid,
            'settlement' => PaymentStatus::Paid,
            'pending' => PaymentStatus::Pending,
            'deny', 'cancel', 'failure' => PaymentStatus::Failed,
            'expire' => PaymentStatus::Expired,
            'refund', 'partial_refund' => PaymentStatus::Refunded,
            default => throw new InvalidArgumentException("Status Midtrans tidak dikenal: {$transactionStatus}."),
        };
    }

    private function parseAmount(mixed $value): int
    {
        if (! is_numeric($value)) {
            throw new InvalidArgumentException('gross_amount Midtrans tidak valid.');
        }

        $amount = (int) round((float) $value);

        if ($amount < 1) {
            throw new InvalidArgumentException('gross_amount Midtrans harus lebih dari 0.');
        }

        return $amount;
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    private function errorMessage(?array $body): string
    {
        $messages = $body['error_messages'] ?? null;

        if (is_array($messages) && $messages !== []) {
            return implode(' ', array_map('strval', $messages));
        }

        return 'respons provider tidak valid.';
    }
}

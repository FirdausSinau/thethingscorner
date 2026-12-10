<?php

namespace App\Services\Payment;

use App\Enums\PaymentMethod;
use App\Models\Order;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function name(): string;

    public function create(Order $order, PaymentMethod $method, ?string $externalId = null): PaymentInstruction;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function parseCallback(array $payload): PaymentEvent;

    public function verifyCallback(Request $request): PaymentEvent;
}

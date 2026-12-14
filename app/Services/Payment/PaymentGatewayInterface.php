<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Payment;

interface PaymentGatewayInterface
{
    /**
     * @param  array<string, mixed>  $cardData
     * @return array<string, mixed>
     */
    public function createPayment(Order $order, array $cardData = []): array;

    /**
     * @return array<string, mixed>
     */
    public function verify3ds(Payment $payment, string $code): array;

    /**
     * @return array<string, mixed>
     */
    public function refund(Payment $payment, ?float $amount = null, ?string $reason = null): array;

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function handleWebhook(array $payload): array;
}

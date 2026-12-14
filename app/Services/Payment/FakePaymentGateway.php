<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Order\OrderWorkflowService;
use App\Services\Support\FakeIntegrationRunner;
use Illuminate\Support\Str;

class FakePaymentGateway implements PaymentGatewayInterface
{
    public const CARD_SUCCESS = '4242424242424242';
    public const CARD_BANK_DECLINED = '4000000000000002';
    public const CARD_INSUFFICIENT_FUNDS = '4000000000009995';

    public function __construct(
        private readonly FakeIntegrationRunner $runner,
    ) {
    }

    public function createPayment(Order $order, array $cardData = []): array
    {
        $rawCard = preg_replace('/\D+/', '', (string) ($cardData['card_number'] ?? '')) ?? '';
        $last4 = strlen($rawCard) >= 4 ? substr($rawCard, -4) : '0000';
        $method = (string) ($cardData['method'] ?? 'card');
        $skip3ds = (bool) ($cardData['skip_3ds'] ?? false);

        $requestLog = [
            'order_number' => $order->order_number,
            'amount' => (float) $order->total,
            'method' => $method,
            'card_last4' => $last4,
        ];

        return $this->runner->run('payment', 'createPayment', $order->id, $requestLog, function () use ($order, $rawCard, $last4, $method, $skip3ds) {
            $transactionId = 'FP-TXN-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6));
            $brand = str_starts_with($rawCard, '4') ? 'Visa' : (str_starts_with($rawCard, '5') ? 'Mastercard' : 'Card');

            if ($rawCard === self::CARD_SUCCESS) {
                $status = $skip3ds ? Payment::STATUS_PAID : Payment::STATUS_REQUIRES_3DS;
                $payment = Payment::create([
                    'order_id' => $order->id,
                    'transaction_id' => $transactionId,
                    'driver' => 'fake',
                    'method' => $method,
                    'status' => $status,
                    'amount' => $order->total,
                    'card_last4' => $last4,
                    'card_brand' => $brand,
                    'attempts' => 0,
                    'paid_at' => $skip3ds ? now() : null,
                    'payload' => ['requires_3ds' => ! $skip3ds],
                ]);

                if ($skip3ds) {
                    $this->markOrderPaid($order, 'Оплата подтверждена FakePay');
                }

                return [
                    'success' => true,
                    'http_code' => 200,
                    'status' => $status,
                    'requires_3ds' => ! $skip3ds,
                    'transaction_id' => $transactionId,
                    'payment' => $payment,
                    'message' => $skip3ds ? 'Оплата прошла успешно.' : 'Требуется подтверждение 3DS-кодом.',
                ];
            }

            $errorMessage = match ($rawCard) {
                self::CARD_BANK_DECLINED => 'Отказано банком',
                self::CARD_INSUFFICIENT_FUNDS => 'Недостаточно средств',
                default => 'Неверные данные карты',
            };

            $httpCode = in_array($rawCard, [self::CARD_BANK_DECLINED, self::CARD_INSUFFICIENT_FUNDS], true) ? 402 : 422;

            $payment = Payment::create([
                'order_id' => $order->id,
                'transaction_id' => $transactionId,
                'driver' => 'fake',
                'method' => $method,
                'status' => Payment::STATUS_FAILED,
                'amount' => $order->total,
                'card_last4' => $last4,
                'card_brand' => $brand,
                'attempts' => 1,
                'error_message' => $errorMessage,
                'payload' => ['reason' => $errorMessage],
            ]);

            return [
                'success' => false,
                'http_code' => $httpCode,
                'status' => Payment::STATUS_FAILED,
                'requires_3ds' => false,
                'transaction_id' => $transactionId,
                'payment' => $payment,
                'message' => $errorMessage,
            ];
        });
    }

    public function verify3ds(Payment $payment, string $code): array
    {
        $maxAttempts = (int) config('mebelshop.fake_3ds_max_attempts', 3);
        $expectedCode = (string) config('mebelshop.fake_3ds_code', '1234');

        $requestLog = [
            'payment_id' => $payment->id,
            'transaction_id' => $payment->transaction_id,
            'attempt' => $payment->attempts + 1,
        ];

        return $this->runner->run('payment', 'verify3ds', $payment->order_id, $requestLog, function () use ($payment, $code, $maxAttempts, $expectedCode) {
            if ($payment->status === Payment::STATUS_PAID) {
                return [
                    'success' => true,
                    'http_code' => 200,
                    'status' => Payment::STATUS_PAID,
                    'payment' => $payment,
                    'message' => 'Платёж уже подтверждён.',
                ];
            }

            if ($payment->status !== Payment::STATUS_REQUIRES_3DS || $payment->attempts >= $maxAttempts) {
                if ($payment->status !== Payment::STATUS_FAILED) {
                    $payment->update([
                        'status' => Payment::STATUS_FAILED,
                        'error_message' => 'Превышено количество попыток ввода 3DS-кода',
                    ]);
                }

                return [
                    'success' => false,
                    'http_code' => 422,
                    'status' => Payment::STATUS_FAILED,
                    'attempts_left' => 0,
                    'payment' => $payment->fresh(),
                    'message' => 'Превышено количество попыток ввода 3DS-кода.',
                ];
            }

            $attempts = $payment->attempts + 1;

            if (trim($code) === $expectedCode) {
                $payment->update([
                    'status' => Payment::STATUS_PAID,
                    'attempts' => $attempts,
                    'paid_at' => now(),
                    'error_message' => null,
                ]);

                if ($payment->order) {
                    $this->markOrderPaid($payment->order, 'Оплата подтверждена через 3DS FakePay');
                }

                return [
                    'success' => true,
                    'http_code' => 200,
                    'status' => Payment::STATUS_PAID,
                    'attempts_left' => $maxAttempts - $attempts,
                    'payment' => $payment->fresh(),
                    'message' => 'Оплата успешно подтверждена.',
                ];
            }

            $exhausted = $attempts >= $maxAttempts;
            $payment->update([
                'attempts' => $attempts,
                'status' => $exhausted ? Payment::STATUS_FAILED : Payment::STATUS_REQUIRES_3DS,
                'error_message' => $exhausted ? 'Превышено количество попыток ввода 3DS-кода' : 'Неверный 3DS-код',
            ]);

            return [
                'success' => false,
                'http_code' => 422,
                'status' => $payment->status,
                'attempts_left' => max(0, $maxAttempts - $attempts),
                'payment' => $payment->fresh(),
                'message' => $exhausted
                    ? 'Превышено количество попыток ввода 3DS-кода. Оплата отклонена.'
                    : 'Неверный 3DS-код. Попробуйте ещё раз.',
            ];
        });
    }

    public function refund(Payment $payment, ?float $amount = null, ?string $reason = null): array
    {
        $requestLog = [
            'payment_id' => $payment->id,
            'transaction_id' => $payment->transaction_id,
            'requested_amount' => $amount,
            'reason' => $reason,
        ];

        return $this->runner->run('payment', 'refund', $payment->order_id, $requestLog, function () use ($payment, $amount, $reason) {
            if (! in_array($payment->status, [Payment::STATUS_PAID, Payment::STATUS_PARTIALLY_REFUNDED], true)) {
                return [
                    'success' => false,
                    'http_code' => 422,
                    'status' => $payment->status,
                    'payment' => $payment,
                    'message' => 'Возврат невозможен: платёж не оплачен или уже полностью возвращён.',
                ];
            }

            $totalPaid = (float) $payment->amount;
            $alreadyRefunded = (float) ($payment->refund_amount ?? 0);
            $availableToRefund = round($totalPaid - $alreadyRefunded, 2);
            $refundDelta = $amount !== null ? round($amount, 2) : $availableToRefund;

            if ($refundDelta <= 0 || $refundDelta > $availableToRefund) {
                return [
                    'success' => false,
                    'http_code' => 422,
                    'status' => $payment->status,
                    'payment' => $payment,
                    'message' => "Некорректная сумма возврата. Доступно к возврату: {$availableToRefund} ₸.",
                ];
            }

            $newRefundTotal = round($alreadyRefunded + $refundDelta, 2);
            $isFullRefund = $newRefundTotal >= $totalPaid;
            $newStatus = $isFullRefund ? Payment::STATUS_REFUNDED : Payment::STATUS_PARTIALLY_REFUNDED;

            $payload = $payment->payload ?? [];
            $payload['refunds'] = array_merge($payload['refunds'] ?? [], [[
                'amount' => $refundDelta,
                'reason' => $reason ?? 'Возврат средств',
                'at' => now()->toIso8601String(),
            ]]);

            $payment->update([
                'status' => $newStatus,
                'refund_amount' => $newRefundTotal,
                'refunded_at' => now(),
                'payload' => $payload,
            ]);

            if ($payment->order && $isFullRefund) {
                $payment->order->update(['payment_status' => Payment::STATUS_REFUNDED]);
            } elseif ($payment->order) {
                $payment->order->update(['payment_status' => Payment::STATUS_PARTIALLY_REFUNDED]);
            }

            return [
                'success' => true,
                'http_code' => 200,
                'status' => $newStatus,
                'refunded_delta' => $refundDelta,
                'refund_amount' => $newRefundTotal,
                'is_full_refund' => $isFullRefund,
                'payment' => $payment->fresh(),
                'message' => $isFullRefund ? 'Выполнен полный возврат средств.' : 'Выполнен частичный возврат средств.',
            ];
        });
    }

    public function handleWebhook(array $payload): array
    {
        $transactionId = (string) ($payload['transaction_id'] ?? '');
        $status = (string) ($payload['status'] ?? '');

        $payment = Payment::with('order')->where('transaction_id', $transactionId)->first();
        if (! $payment && ! empty($payload['payment_id'])) {
            $payment = Payment::with('order')->find($payload['payment_id']);
        }

        return $this->runner->run(
            'payment',
            'webhook',
            $payment?->order_id,
            $payload,
            function () use ($payment, $status, $payload) {
                if (! $payment) {
                    return [
                        'success' => false,
                        'http_code' => 404,
                        'message' => 'Платёж по указанному transaction_id не найден.',
                    ];
                }

                $normalized = match (strtolower($status)) {
                    'paid', 'success', 'succeeded' => Payment::STATUS_PAID,
                    'failed', 'declined', 'error' => Payment::STATUS_FAILED,
                    'refunded' => Payment::STATUS_REFUNDED,
                    default => null,
                };

                if ($normalized === null) {
                    return [
                        'success' => false,
                        'http_code' => 422,
                        'message' => "Неизвестный статус callback: {$status}",
                    ];
                }

                if ($normalized === Payment::STATUS_PAID) {
                    if ($payment->status !== Payment::STATUS_PAID) {
                        $payment->update([
                            'status' => Payment::STATUS_PAID,
                            'paid_at' => $payment->paid_at ?? now(),
                            'error_message' => null,
                            'payload' => array_merge($payment->payload ?? [], ['webhook' => $payload]),
                        ]);
                    }

                    if ($payment->order) {
                        $this->markOrderPaid($payment->order, 'Оплата подтверждена webhook FakePay');
                    }
                } elseif ($normalized === Payment::STATUS_FAILED) {
                    $payment->update([
                        'status' => Payment::STATUS_FAILED,
                        'error_message' => (string) ($payload['error_message'] ?? 'Платёж отклонён по webhook'),
                        'payload' => array_merge($payment->payload ?? [], ['webhook' => $payload]),
                    ]);
                } elseif ($normalized === Payment::STATUS_REFUNDED) {
                    $payment->update([
                        'status' => Payment::STATUS_REFUNDED,
                        'refund_amount' => $payment->amount,
                        'refunded_at' => $payment->refunded_at ?? now(),
                        'payload' => array_merge($payment->payload ?? [], ['webhook' => $payload]),
                    ]);
                    if ($payment->order) {
                        $payment->order->update(['payment_status' => Payment::STATUS_REFUNDED]);
                    }
                }

                return [
                    'success' => true,
                    'http_code' => 200,
                    'status' => $payment->fresh()->status,
                    'payment' => $payment->fresh(),
                    'message' => 'Webhook обработан.',
                ];
            },
            respectErrorMode: false
        );
    }

    private function markOrderPaid(Order $order, string $comment): void
    {
        $order->refresh();
        /** @var OrderWorkflowService $workflow */
        $workflow = app(OrderWorkflowService::class);

        if ($order->status === Order::STATUS_NEW) {
            $order = $workflow->transition($order, Order::STATUS_AWAITING_PAYMENT, null, 'Ожидает подтверждения оплаты');
        }

        if ($order->status === Order::STATUS_AWAITING_PAYMENT) {
            $workflow->transition($order, Order::STATUS_PAID, null, $comment);
        } else {
            $order->update([
                'payment_status' => Payment::STATUS_PAID,
                'paid_at' => $order->paid_at ?? now(),
            ]);
        }
    }
}

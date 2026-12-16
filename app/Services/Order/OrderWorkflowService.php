<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Delivery\DeliveryProviderInterface;
use App\Services\Delivery\FakeDeliveryProvider;
use App\Services\Exceptions\InvalidOrderTransitionException;
use App\Services\Inventory\StockService;
use App\Services\Notification\NotificationSenderInterface;
use App\Services\Payment\PaymentGatewayInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

class OrderWorkflowService
{
    /**
     * Допустимые переходы жизненного цикла заказа по README.md.
     *
     * @var array<string, list<string>>
     */
    public const TRANSITIONS = [
        Order::STATUS_NEW => [
            Order::STATUS_AWAITING_PAYMENT,
            Order::STATUS_CONFIRMED,
            Order::STATUS_CANCELLED,
        ],
        Order::STATUS_AWAITING_PAYMENT => [
            Order::STATUS_PAID,
            Order::STATUS_CANCELLED,
        ],
        Order::STATUS_PAID => [
            Order::STATUS_CONFIRMED,
            Order::STATUS_ASSEMBLING,
            Order::STATUS_SHIPPED,
            Order::STATUS_CANCELLED,
        ],
        Order::STATUS_CONFIRMED => [
            Order::STATUS_ASSEMBLING,
            Order::STATUS_SHIPPED,
            Order::STATUS_CANCELLED,
        ],
        Order::STATUS_ASSEMBLING => [
            Order::STATUS_SHIPPED,
        ],
        Order::STATUS_SHIPPED => [
            Order::STATUS_DELIVERED,
        ],
        Order::STATUS_DELIVERED => [
            Order::STATUS_COMPLETED,
            Order::STATUS_RETURNED,
        ],
        Order::STATUS_COMPLETED => [],
        Order::STATUS_CANCELLED => [],
        Order::STATUS_RETURNED => [],
    ];

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        Order::STATUS_NEW => 'Новый',
        Order::STATUS_AWAITING_PAYMENT => 'Ожидает оплаты',
        Order::STATUS_PAID => 'Оплачен',
        Order::STATUS_CONFIRMED => 'Подтверждён',
        Order::STATUS_ASSEMBLING => 'Комплектуется',
        Order::STATUS_SHIPPED => 'Передан в доставку',
        Order::STATUS_DELIVERED => 'Доставлен',
        Order::STATUS_COMPLETED => 'Завершён',
        Order::STATUS_CANCELLED => 'Отменён',
        Order::STATUS_RETURNED => 'Возврат',
    ];

    public function __construct(
        private readonly StockService $stockService,
        private readonly DeliveryProviderInterface $deliveryProvider,
        private readonly PaymentGatewayInterface $paymentGateway,
        private readonly NotificationSenderInterface $notificationSender,
    ) {
    }

    /**
     * @return list<string>
     */
    public function allowedTransitions(string $fromStatus): array
    {
        return self::TRANSITIONS[$fromStatus] ?? [];
    }

    public function canTransition(string $fromStatus, string $toStatus): bool
    {
        return in_array($toStatus, $this->allowedTransitions($fromStatus), true);
    }

    /**
     * Создаёт заказ и резервирует остатки в одной транзакции.
     *
     * @param  array<string, mixed>  $orderData
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createOrder(array $orderData, array $items, ?User $actor = null): Order
    {
        $order = DB::transaction(function () use ($orderData, $items, $actor) {
            $orderNumber = $orderData['order_number'] ?? $this->generateOrderNumber();
            $paymentMethod = (string) ($orderData['payment_method'] ?? 'online');

            $order = Order::create(array_merge($orderData, [
                'order_number' => $orderNumber,
                'status' => Order::STATUS_NEW,
                'payment_method' => $paymentMethod,
                'payment_status' => Payment::STATUS_PENDING,
                'delivery_status' => 'pending',
                'payment_expires_at' => $paymentMethod === 'online'
                    ? now()->addMinutes((int) config('mebelshop.order_payment_timeout_min', 30))
                    : null,
            ]));

            foreach ($items as $itemData) {
                OrderItem::create(array_merge($itemData, [
                    'order_id' => $order->id,
                ]));
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => Order::STATUS_NEW,
                'changed_by' => $actor?->id,
                'comment' => 'Заказ оформлен',
            ]);

            $this->stockService->reserveForOrder($order, $actor?->id);

            return $order;
        });

        $this->notifyStatusChanged($order, null, Order::STATUS_NEW);

        if ($order->payment_method === 'online') {
            return $this->transition($order, Order::STATUS_AWAITING_PAYMENT, $actor, 'Ожидает онлайн-оплаты');
        }

        if ((bool) ($orderData['auto_confirm'] ?? false)) {
            return $this->transition($order, Order::STATUS_CONFIRMED, $actor, 'Подтверждён автоматически (оплата при получении)');
        }

        return $order->fresh(['items', 'statusHistory']);
    }

    /**
     * Выполняет валидированный переход статуса заказа,
     * обновляет складские остатки и пишет историю статусов в транзакции.
     *
     * @param  array<string, mixed>  $context
     */
    public function transition(
        Order $order,
        string $toStatus,
        ?User $actor = null,
        ?string $comment = null,
        array $context = []
    ): Order {
        $result = DB::transaction(function () use ($order, $toStatus, $actor, $comment) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $fromStatus = $lockedOrder->status;

            if (! $this->canTransition($fromStatus, $toStatus)) {
                throw new InvalidOrderTransitionException(
                    "Недопустимый переход статуса заказа {$lockedOrder->order_number}: {$fromStatus} → {$toStatus}."
                );
            }

            $updates = ['status' => $toStatus];

            switch ($toStatus) {
                case Order::STATUS_AWAITING_PAYMENT:
                    $updates['payment_expires_at'] = $lockedOrder->payment_expires_at
                        ?? now()->addMinutes((int) config('mebelshop.order_payment_timeout_min', 30));
                    break;

                case Order::STATUS_PAID:
                    $updates['payment_status'] = Payment::STATUS_PAID;
                    $updates['paid_at'] = $lockedOrder->paid_at ?? now();
                    break;

                case Order::STATUS_SHIPPED:
                    $this->stockService->deductForOrder($lockedOrder, $actor?->id);
                    $updates['delivery_status'] = FakeDeliveryProvider::STATUS_IN_TRANSIT;
                    break;

                case Order::STATUS_DELIVERED:
                    $updates['delivery_status'] = FakeDeliveryProvider::STATUS_DELIVERED;
                    break;

                case Order::STATUS_COMPLETED:
                    $updates['completed_at'] = now();
                    break;

                case Order::STATUS_CANCELLED:
                    $this->stockService->releaseForOrder($lockedOrder, $actor?->id);
                    $updates['cancelled_at'] = now();
                    $updates['delivery_status'] = FakeDeliveryProvider::STATUS_CANCELLED;
                    break;

                case Order::STATUS_RETURNED:
                    $this->stockService->returnForOrder($lockedOrder, $actor?->id);
                    $updates['delivery_status'] = FakeDeliveryProvider::STATUS_RETURNED;
                    break;
            }

            $lockedOrder->update($updates);

            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'changed_by' => $actor?->id,
                'comment' => $comment ?? $this->defaultComment($toStatus),
            ]);

            return [
                'order' => $lockedOrder,
                'from_status' => $fromStatus,
            ];
        });

        /** @var Order $updatedOrder */
        $updatedOrder = $result['order'];
        $fromStatus = $result['from_status'];

        $this->handleExternalSideEffects($updatedOrder, $fromStatus, $toStatus, $context);
        $this->notifyStatusChanged($updatedOrder, $fromStatus, $toStatus);

        return $updatedOrder->fresh(['items', 'statusHistory', 'payments', 'shipments']);
    }

    /**
     * Внешние/фейк-интеграции выполняются вне DB-транзакции заказа,
     * чтобы сбой фейк-сервиса (FAKE_SERVICES_ERROR_MODE=true) не ронял заказ.
     *
     * @param  array<string, mixed>  $context
     */
    private function handleExternalSideEffects(Order $order, string $fromStatus, string $toStatus, array $context): void
    {
        try {
            if ($toStatus === Order::STATUS_SHIPPED && ! ($context['skip_shipment'] ?? false)) {
                $this->deliveryProvider->createShipment($order);
            } elseif ($toStatus === Order::STATUS_DELIVERED) {
                $shipment = Shipment::where('order_id', $order->id)->latest()->first();
                if ($shipment && $shipment->status !== FakeDeliveryProvider::STATUS_DELIVERED) {
                    $this->deliveryProvider->updateStatus(
                        $shipment,
                        FakeDeliveryProvider::STATUS_DELIVERED,
                        'Заказ доставлен покупателю',
                        $order->city_name
                    );
                }
            } elseif (
                ($toStatus === Order::STATUS_CANCELLED && $fromStatus === Order::STATUS_PAID)
                || $toStatus === Order::STATUS_RETURNED
            ) {
                $paidPayment = $order->payments()
                    ->whereIn('status', [Payment::STATUS_PAID, Payment::STATUS_PARTIALLY_REFUNDED])
                    ->latest()
                    ->first();

                if ($paidPayment) {
                    $this->paymentGateway->refund(
                        $paidPayment,
                        null,
                        $toStatus === Order::STATUS_RETURNED ? 'Возврат по заявке клиента' : 'Отмена оплаченного заказа'
                    );
                }
            }
        } catch (Throwable) {
            // Сбой фейк-интеграции уже логируется раннером и не должен ронять процесс
        }
    }

    private function notifyStatusChanged(Order $order, ?string $fromStatus, string $toStatus): void
    {
        $label = self::STATUS_LABELS[$toStatus] ?? $toStatus;
        $subject = "MebelShop: заказ {$order->order_number} — {$label}";
        $body = "Здравствуйте, {$order->customer_name}! Статус вашего заказа {$order->order_number} изменён на «{$label}».";

        $context = [
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'type' => "order_status_{$toStatus}",
            'payload' => [
                'order_number' => $order->order_number,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
            ],
        ];

        try {
            if ($order->customer_email) {
                $this->notificationSender->sendEmail($order->customer_email, $subject, $body, $context);
            }
            if ($order->customer_phone) {
                $this->notificationSender->sendSms(
                    $order->customer_phone,
                    "MebelShop: заказ {$order->order_number} — {$label}.",
                    $context
                );
            }
        } catch (Throwable) {
            // Ошибка уведомлений не прерывает изменение статуса заказа
        }
    }

    private function generateOrderNumber(): string
    {
        $year = now()->format('Y');
        $lastId = (int) (Order::withTrashed()->max('id') ?? 0) + 1;

        do {
            $candidate = sprintf('MB-%s-%06d', $year, $lastId);
            $lastId++;
        } while (Order::withTrashed()->where('order_number', $candidate)->exists());

        return $candidate;
    }

    private function defaultComment(string $status): string
    {
        $label = self::STATUS_LABELS[$status] ?? $status;

        return "Статус изменён на «{$label}»";
    }
}

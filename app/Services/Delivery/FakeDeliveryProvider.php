<?php

namespace App\Services\Delivery;

use App\Models\City;
use App\Models\District;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Services\Support\FakeIntegrationRunner;

class FakeDeliveryProvider implements DeliveryProviderInterface
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CREATED = 'created';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_OUT_FOR_DELIVERY = 'out_for_delivery';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_CANCELLED = 'cancelled';

    public function __construct(
        private readonly FakeIntegrationRunner $runner,
    ) {
    }

    public function calculate(array $address, array $items = []): array
    {
        $requestLog = [
            'address' => $address,
            'items_count' => count($items),
        ];

        $result = $this->runner->run('delivery', 'calculate', null, $requestLog, function () use ($address, $items) {
            $method = (string) ($address['delivery_method'] ?? 'courier');
            if ($method === 'pickup') {
                return [
                    'success' => true,
                    'http_code' => 200,
                    'cost' => 0.00,
                    'is_free' => true,
                    'free_delivery_threshold' => null,
                    'remaining_for_free' => 0.00,
                    'estimated_days_min' => 0,
                    'estimated_days_max' => 1,
                    'message' => 'Самовывоз со склада — бесплатно.',
                ];
            }

            $city = ! empty($address['city_id'])
                ? City::find($address['city_id'])
                : (! empty($address['city_slug']) ? City::where('slug', $address['city_slug'])->first() : null);

            $district = ! empty($address['district_id'])
                ? District::find($address['district_id'])
                : null;

            $basePrice = (float) ($district?->delivery_price ?? $city?->delivery_base_price ?? 5000.00);
            $threshold = $city?->free_delivery_threshold !== null
                ? (float) $city->free_delivery_threshold
                : (float) config('mebelshop.free_delivery_default_threshold', 150000.00);

            $itemsSubtotal = (float) ($address['subtotal'] ?? 0);
            if ($itemsSubtotal <= 0 && ! empty($items)) {
                foreach ($items as $item) {
                    $qty = (int) ($item['quantity'] ?? 1);
                    $price = (float) ($item['price'] ?? 0);
                    $itemsSubtotal += $price * $qty;
                }
            }

            // Наценка за крупногабаритный заказ (более 3 позиций)
            $totalUnits = array_sum(array_map(fn ($item) => (int) ($item['quantity'] ?? 1), $items));
            $oversizeSurcharge = $totalUnits > 3 ? 2500.00 : 0.00;

            $isFree = $threshold > 0 && $itemsSubtotal >= $threshold;
            $cost = $isFree ? 0.00 : round($basePrice + $oversizeSurcharge, 2);
            $remainingForFree = $isFree ? 0.00 : max(0.00, round($threshold - $itemsSubtotal, 2));

            return [
                'success' => true,
                'http_code' => 200,
                'cost' => $cost,
                'is_free' => $isFree,
                'free_delivery_threshold' => $threshold,
                'remaining_for_free' => $remainingForFree,
                'estimated_days_min' => (int) ($city?->delivery_days_min ?? 1),
                'estimated_days_max' => (int) ($city?->delivery_days_max ?? 3),
                'message' => $isFree ? 'Доставка бесплатная.' : 'Стоимость доставки рассчитана.',
            ];
        });

        // При сбое фейк-сервиса оформление заказа не падает — возвращаем резервный расчёт
        if (! ($result['success'] ?? false)) {
            $fallbackCost = (string) ($address['delivery_method'] ?? 'courier') === 'pickup' ? 0.00 : 5000.00;

            return array_merge($result, [
                'fallback' => true,
                'cost' => $fallbackCost,
                'is_free' => $fallbackCost === 0.00,
                'free_delivery_threshold' => (float) config('mebelshop.free_delivery_default_threshold', 150000.00),
                'remaining_for_free' => 0.00,
                'estimated_days_min' => 2,
                'estimated_days_max' => 5,
            ]);
        }

        return $result;
    }

    public function createShipment(Order $order): array
    {
        $requestLog = [
            'order_number' => $order->order_number,
            'city' => $order->city_name,
            'delivery_method' => $order->delivery_method,
        ];

        return $this->runner->run('delivery', 'createShipment', $order->id, $requestLog, function () use ($order) {
            $existing = $order->shipments()->latest()->first();
            if ($existing && $existing->tracking_number) {
                return [
                    'success' => true,
                    'http_code' => 200,
                    'tracking_number' => $existing->tracking_number,
                    'shipment' => $existing,
                    'message' => 'Отправление уже создано.',
                ];
            }

            $trackingNumber = $this->generateTrackingNumber();
            $estimatedDays = (int) ($order->city?->delivery_days_max ?? 3);

            $shipment = Shipment::create([
                'order_id' => $order->id,
                'driver' => 'fake',
                'tracking_number' => $trackingNumber,
                'status' => self::STATUS_IN_TRANSIT,
                'cost' => $order->delivery_cost,
                'estimated_days' => $estimatedDays,
                'estimated_delivery_at' => now()->addDays($estimatedDays),
                'shipped_at' => now(),
                'payload' => [
                    'city' => $order->city_name,
                    'district' => $order->district_name,
                ],
            ]);

            ShipmentEvent::create([
                'shipment_id' => $shipment->id,
                'status' => self::STATUS_CREATED,
                'description' => 'Отправление зарегистрировано в Фейк-доставке',
                'location' => 'Склад MebelShop',
                'occurred_at' => now(),
            ]);

            ShipmentEvent::create([
                'shipment_id' => $shipment->id,
                'status' => self::STATUS_IN_TRANSIT,
                'description' => 'Заказ передан курьерской службе и находится в пути',
                'location' => $order->city_name ?? 'Алматы',
                'occurred_at' => now(),
            ]);

            $order->update(['delivery_status' => self::STATUS_IN_TRANSIT]);

            return [
                'success' => true,
                'http_code' => 200,
                'tracking_number' => $trackingNumber,
                'shipment' => $shipment->load('events'),
                'message' => "Отправление {$trackingNumber} создано.",
            ];
        });
    }

    public function getStatus(string $trackingNumber): array
    {
        $shipment = Shipment::with('events')->where('tracking_number', $trackingNumber)->first();

        return $this->runner->run(
            'delivery',
            'getStatus',
            $shipment?->order_id,
            ['tracking_number' => $trackingNumber],
            function () use ($shipment, $trackingNumber) {
                if (! $shipment) {
                    return [
                        'success' => false,
                        'http_code' => 404,
                        'tracking_number' => $trackingNumber,
                        'message' => 'Отправление с указанным трек-номером не найдено.',
                    ];
                }

                return [
                    'success' => true,
                    'http_code' => 200,
                    'tracking_number' => $shipment->tracking_number,
                    'status' => $shipment->status,
                    'estimated_delivery_at' => $shipment->estimated_delivery_at?->toIso8601String(),
                    'shipped_at' => $shipment->shipped_at?->toIso8601String(),
                    'delivered_at' => $shipment->delivered_at?->toIso8601String(),
                    'events' => $shipment->events->map(fn (ShipmentEvent $e) => [
                        'status' => $e->status,
                        'description' => $e->description,
                        'location' => $e->location,
                        'occurred_at' => $e->occurred_at?->toIso8601String(),
                    ])->all(),
                    'shipment' => $shipment,
                ];
            }
        );
    }

    public function updateStatus(
        Shipment $shipment,
        string $status,
        ?string $description = null,
        ?string $location = null
    ): array {
        $allowed = [
            self::STATUS_PENDING,
            self::STATUS_CREATED,
            self::STATUS_IN_TRANSIT,
            self::STATUS_OUT_FOR_DELIVERY,
            self::STATUS_DELIVERED,
            self::STATUS_RETURNED,
            self::STATUS_CANCELLED,
        ];

        $requestLog = [
            'tracking_number' => $shipment->tracking_number,
            'status' => $status,
            'location' => $location,
        ];

        return $this->runner->run('delivery', 'updateStatus', $shipment->order_id, $requestLog, function () use ($shipment, $status, $description, $location, $allowed) {
            if (! in_array($status, $allowed, true)) {
                return [
                    'success' => false,
                    'http_code' => 422,
                    'message' => "Недопустимый статус доставки: {$status}",
                ];
            }

            $updates = ['status' => $status];
            if ($status === self::STATUS_IN_TRANSIT && ! $shipment->shipped_at) {
                $updates['shipped_at'] = now();
            }
            if ($status === self::STATUS_DELIVERED) {
                $updates['delivered_at'] = now();
            }

            $shipment->update($updates);

            ShipmentEvent::create([
                'shipment_id' => $shipment->id,
                'status' => $status,
                'description' => $description ?? $this->defaultDescriptionFor($status),
                'location' => $location ?? $shipment->order?->city_name ?? 'Алматы',
                'occurred_at' => now(),
            ]);

            if ($shipment->order) {
                $shipment->order->update(['delivery_status' => $status]);
            }

            return [
                'success' => true,
                'http_code' => 200,
                'status' => $status,
                'shipment' => $shipment->fresh('events'),
                'message' => 'Статус доставки обновлён.',
            ];
        });
    }

    private function generateTrackingNumber(): string
    {
        do {
            $candidate = 'FD-KZ-' . random_int(10000000, 99999999);
        } while (Shipment::where('tracking_number', $candidate)->exists());

        return $candidate;
    }

    private function defaultDescriptionFor(string $status): string
    {
        return match ($status) {
            self::STATUS_CREATED => 'Отправление создано',
            self::STATUS_IN_TRANSIT => 'В пути между сортировочными центрами',
            self::STATUS_OUT_FOR_DELIVERY => 'Передано курьеру для вручения',
            self::STATUS_DELIVERED => 'Заказ доставлен получателю',
            self::STATUS_RETURNED => 'Возвращено отправителю',
            self::STATUS_CANCELLED => 'Отправление отменено',
            default => 'Обновление статуса доставки',
        };
    }
}

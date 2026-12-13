<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\Service;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $customers = User::where('role', User::ROLE_CUSTOMER)->with('addresses')->get();
        $manager = User::where('role', User::ROLE_MANAGER)->first();
        $storekeeper = User::where('role', User::ROLE_STOREKEEPER)->first();
        $cities = City::with('districts')->get();
        $defaultWarehouse = Warehouse::where('is_default', true)->first() ?? Warehouse::first();
        $services = Service::all();
        $activePromos = PromoCode::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get();

        // Товарные варианты, у которых точно есть остаток на основном складе
        $availableVariants = ProductVariant::with('product')
            ->whereHas('stocks', fn ($q) => $q->where('warehouse_id', $defaultWarehouse?->id)->where('quantity', '>=', 5))
            ->get();

        // 55 заказов во всех статусах жизненного цикла за последние 30 дней
        $statusPlan = array_merge(
            array_fill(0, 4, Order::STATUS_NEW),
            array_fill(0, 5, Order::STATUS_AWAITING_PAYMENT),
            array_fill(0, 5, Order::STATUS_PAID),
            array_fill(0, 5, Order::STATUS_CONFIRMED),
            array_fill(0, 6, Order::STATUS_ASSEMBLING),
            array_fill(0, 6, Order::STATUS_SHIPPED),
            array_fill(0, 8, Order::STATUS_DELIVERED),
            array_fill(0, 10, Order::STATUS_COMPLETED),
            array_fill(0, 4, Order::STATUS_CANCELLED),
            array_fill(0, 2, Order::STATUS_RETURNED),
        );

        foreach ($statusPlan as $index => $targetStatus) {
            $orderNum = $index + 1;
            $daysAgo = (int) floor(($index / count($statusPlan)) * 29);
            // Свежие статусы ближе к текущему дню, завершённые — постарше
            if (in_array($targetStatus, [Order::STATUS_NEW, Order::STATUS_AWAITING_PAYMENT], true)) {
                $daysAgo = $index % 3;
            } elseif (in_array($targetStatus, [Order::STATUS_COMPLETED, Order::STATUS_DELIVERED], true)) {
                $daysAgo = 7 + ($index % 22);
            }

            $createdAt = now()->subDays($daysAgo)->subHours(($index * 3) % 20)->subMinutes(($index * 11) % 55);

            $isGuest = ($orderNum % 15 === 0);
            $customer = $isGuest ? null : $customers[$index % $customers->count()];
            $address = $customer?->addresses->first();

            $city = $address?->city_id
                ? $cities->firstWhere('id', $address->city_id)
                : $cities[$index % $cities->count()];
            $district = $address?->district_id
                ? $city->districts->firstWhere('id', $address->district_id)
                : $city->districts->first();

            $isOnline = ! in_array($targetStatus, [Order::STATUS_NEW], true) && ($index % 4 !== 0 || $targetStatus === Order::STATUS_AWAITING_PAYMENT || $targetStatus === Order::STATUS_PAID);
            $paymentMethod = $isOnline ? 'online' : 'cash_on_delivery';
            $deliveryMethod = ($index % 7 === 0) ? 'pickup' : 'courier';

            $itemsCount = 1 + ($index % 3);
            $subtotal = 0.00;
            $servicesCost = 0.00;
            $pickedItems = [];

            for ($k = 0; $k < $itemsCount; $k++) {
                $variant = $availableVariants[($index * 3 + $k * 5) % $availableVariants->count()];
                $qty = ($k === 0 && $index % 5 === 0) ? 2 : 1;
                $linePrice = (float) $variant->price * $qty;

                $selectedServicesSnapshot = [];
                $itemServicesTotal = 0.00;
                if ($k === 0 && $services->isNotEmpty() && $index % 3 === 0) {
                    $srv = $services[$index % $services->count()];
                    $selectedServicesSnapshot[] = [
                        'id' => $srv->id,
                        'name' => $srv->name,
                        'price' => (float) $srv->price,
                    ];
                    $itemServicesTotal = (float) $srv->price;
                }

                $subtotal += $linePrice;
                $servicesCost += $itemServicesTotal;

                $pickedItems[] = [
                    'variant' => $variant,
                    'qty' => $qty,
                    'services_snapshot' => $selectedServicesSnapshot,
                    'services_total' => $itemServicesTotal,
                    'line_total' => $linePrice + $itemServicesTotal,
                ];
            }

            $promo = null;
            $discountAmount = 0.00;
            if ($activePromos->isNotEmpty() && $index % 5 === 0) {
                $candidatePromo = $activePromos[$index % $activePromos->count()];
                if ($subtotal >= (float) $candidatePromo->min_order_amount) {
                    $promo = $candidatePromo;
                    if ($promo->type === PromoCode::TYPE_PERCENT) {
                        $calc = round($subtotal * ((float) $promo->value / 100), 2);
                        $discountAmount = $promo->max_discount_amount
                            ? min($calc, (float) $promo->max_discount_amount)
                            : $calc;
                    } else {
                        $discountAmount = min((float) $promo->value, $subtotal);
                    }
                }
            }

            $deliveryCost = 0.00;
            if ($deliveryMethod === 'courier' && $city) {
                $freeThreshold = $city->free_delivery_threshold ? (float) $city->free_delivery_threshold : null;
                if ($freeThreshold === null || ($subtotal - $discountAmount) < $freeThreshold) {
                    $deliveryCost = (float) ($district?->delivery_price ?? $city->delivery_base_price);
                }
            }

            $total = max(0.00, $subtotal - $discountAmount + $deliveryCost + $servicesCost);

            $paymentStatus = match ($targetStatus) {
                Order::STATUS_PAID,
                Order::STATUS_CONFIRMED,
                Order::STATUS_ASSEMBLING,
                Order::STATUS_SHIPPED,
                Order::STATUS_DELIVERED,
                Order::STATUS_COMPLETED => $isOnline ? Payment::STATUS_PAID : Payment::STATUS_PENDING,
                Order::STATUS_RETURNED => Payment::STATUS_REFUNDED,
                Order::STATUS_CANCELLED => $isOnline ? Payment::STATUS_FAILED : Payment::STATUS_PENDING,
                default => Payment::STATUS_PENDING,
            };

            $deliveryStatus = match ($targetStatus) {
                Order::STATUS_SHIPPED => 'in_transit',
                Order::STATUS_DELIVERED, Order::STATUS_COMPLETED => 'delivered',
                Order::STATUS_RETURNED => 'returned',
                Order::STATUS_CANCELLED => 'cancelled',
                default => 'pending',
            };

            $order = Order::create([
                'order_number' => sprintf('MB-2026-%06d', $orderNum),
                'user_id' => $customer?->id,
                'promo_code_id' => $promo?->id,
                'status' => $targetStatus,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'delivery_method' => $deliveryMethod,
                'delivery_status' => $deliveryStatus,
                'customer_name' => $customer?->name ?? 'Гость Тестовый #' . $orderNum,
                'customer_phone' => $customer?->phone ?? sprintf('+7 707 900 %02d %02d', $orderNum % 99, ($orderNum * 3) % 99),
                'customer_email' => $customer?->email ?? "guest{$orderNum}@mebelshop.test",
                'city_id' => $city?->id,
                'district_id' => $district?->id,
                'city_name' => $city?->name,
                'district_name' => $district?->name,
                'street' => $address?->street ?? 'ул. Абая',
                'building' => $address?->building ?? (string) (10 + $orderNum),
                'apartment' => $address?->apartment ?? (string) (5 + $orderNum),
                'floor' => $address?->floor ?? '3',
                'has_elevator' => $address?->has_elevator ?? true,
                'delivery_comment' => $index % 4 === 0 ? 'Позвонить за 1 час до доставки' : null,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'delivery_cost' => $deliveryCost,
                'services_cost' => $servicesCost,
                'total' => $total,
                'promo_code_snapshot' => $promo?->code,
                'payment_expires_at' => $targetStatus === Order::STATUS_AWAITING_PAYMENT ? now()->addMinutes(25) : $createdAt->copy()->addMinutes(30),
                'paid_at' => $paymentStatus === Payment::STATUS_PAID || $paymentStatus === Payment::STATUS_REFUNDED ? $createdAt->copy()->addMinutes(4) : null,
                'cancelled_at' => $targetStatus === Order::STATUS_CANCELLED ? $createdAt->copy()->addHours(2) : null,
                'completed_at' => $targetStatus === Order::STATUS_COMPLETED ? $createdAt->copy()->addDays(4) : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            // Позиции заказа и движение по складу
            foreach ($pickedItems as $item) {
                $variant = $item['variant'];
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_name' => $variant->name,
                    'sku' => $variant->sku,
                    'price' => $variant->price,
                    'quantity' => $item['qty'],
                    'services_snapshot' => $item['services_snapshot'] ?: null,
                    'services_total' => $item['services_total'],
                    'total' => $item['line_total'],
                ]);

                if ($defaultWarehouse) {
                    $stock = Stock::where('warehouse_id', $defaultWarehouse->id)
                        ->where('product_variant_id', $variant->id)
                        ->first();

                    if ($stock) {
                        $free = max(0, $stock->quantity - $stock->reserved_quantity);
                        if ($free >= $item['qty']) {
                            if (in_array($targetStatus, [Order::STATUS_AWAITING_PAYMENT, Order::STATUS_PAID, Order::STATUS_CONFIRMED, Order::STATUS_ASSEMBLING], true)) {
                                $stock->increment('reserved_quantity', $item['qty']);
                                StockMovement::create([
                                    'warehouse_id' => $defaultWarehouse->id,
                                    'product_id' => $variant->product_id,
                                    'product_variant_id' => $variant->id,
                                    'order_id' => $order->id,
                                    'user_id' => $customer?->id,
                                    'type' => StockMovement::TYPE_RESERVE,
                                    'quantity' => $item['qty'],
                                    'balance_after' => $stock->quantity,
                                    'reason' => "Резерв под заказ {$order->order_number}",
                                    'created_at' => $createdAt,
                                    'updated_at' => $createdAt,
                                ]);
                            } elseif (in_array($targetStatus, [Order::STATUS_SHIPPED, Order::STATUS_DELIVERED, Order::STATUS_COMPLETED], true)) {
                                $stock->decrement('quantity', $item['qty']);
                                StockMovement::create([
                                    'warehouse_id' => $defaultWarehouse->id,
                                    'product_id' => $variant->product_id,
                                    'product_variant_id' => $variant->id,
                                    'order_id' => $order->id,
                                    'user_id' => $storekeeper?->id,
                                    'type' => StockMovement::TYPE_OUTGOING,
                                    'quantity' => -$item['qty'],
                                    'balance_after' => $stock->quantity,
                                    'reason' => "Отгрузка по заказу {$order->order_number}",
                                    'created_at' => $createdAt->copy()->addHours(12),
                                    'updated_at' => $createdAt->copy()->addHours(12),
                                ]);
                            }
                        }
                    }
                }
            }

            // История смены статусов
            $chain = $this->statusChainFor($targetStatus, $isOnline);
            $prevStatus = null;
            foreach ($chain as $stepIndex => $stepStatus) {
                $stepTime = $createdAt->copy()->addHours($stepIndex * 6);
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'from_status' => $prevStatus,
                    'to_status' => $stepStatus,
                    'changed_by' => match ($stepStatus) {
                        Order::STATUS_CONFIRMED, Order::STATUS_CANCELLED, Order::STATUS_RETURNED => $manager?->id,
                        Order::STATUS_ASSEMBLING, Order::STATUS_SHIPPED => $storekeeper?->id,
                        default => null,
                    },
                    'comment' => "Переход в статус «{$stepStatus}»",
                    'created_at' => $stepTime,
                    'updated_at' => $stepTime,
                ]);
                $prevStatus = $stepStatus;
            }

            // Платёж FakePay
            if ($isOnline) {
                Payment::create([
                    'order_id' => $order->id,
                    'transaction_id' => sprintf('FP-TXN-2026-%06d', $orderNum),
                    'driver' => 'fake',
                    'method' => 'card',
                    'status' => $paymentStatus,
                    'amount' => $total,
                    'card_last4' => $paymentStatus === Payment::STATUS_FAILED ? '0002' : '4242',
                    'card_brand' => 'Visa',
                    'attempts' => 1,
                    'error_message' => $paymentStatus === Payment::STATUS_FAILED ? 'Отказано банком (тест)' : null,
                    'paid_at' => $order->paid_at,
                    'refunded_at' => $paymentStatus === Payment::STATUS_REFUNDED ? $createdAt->copy()->addDays(3) : null,
                    'refund_amount' => $paymentStatus === Payment::STATUS_REFUNDED ? $total : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }

            // Доставка Фейк-доставка
            if (in_array($targetStatus, [Order::STATUS_SHIPPED, Order::STATUS_DELIVERED, Order::STATUS_COMPLETED, Order::STATUS_RETURNED], true)) {
                $shippedAt = $createdAt->copy()->addHours(18);
                $deliveredAt = in_array($targetStatus, [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED, Order::STATUS_RETURNED], true)
                    ? $createdAt->copy()->addDays(2)
                    : null;

                $shipment = Shipment::create([
                    'order_id' => $order->id,
                    'driver' => 'fake',
                    'tracking_number' => sprintf('FD-KZ-%08d', 48213000 + $orderNum),
                    'status' => $deliveredAt ? 'delivered' : 'in_transit',
                    'cost' => $deliveryCost,
                    'estimated_days' => 2,
                    'estimated_delivery_at' => $createdAt->copy()->addDays(2),
                    'shipped_at' => $shippedAt,
                    'delivered_at' => $deliveredAt,
                    'created_at' => $shippedAt,
                    'updated_at' => $shippedAt,
                ]);

                ShipmentEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => 'created',
                    'description' => 'Отправление создано и передано курьерской службе',
                    'location' => 'Склад Алматы',
                    'occurred_at' => $shippedAt,
                ]);

                ShipmentEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => 'in_transit',
                    'description' => 'В пути к получателю',
                    'location' => $city?->name ?? 'Алматы',
                    'occurred_at' => $shippedAt->copy()->addHours(6),
                ]);

                if ($deliveredAt) {
                    ShipmentEvent::create([
                        'shipment_id' => $shipment->id,
                        'status' => 'delivered',
                        'description' => 'Заказ вручён получателю',
                        'location' => $city?->name ?? 'Алматы',
                        'occurred_at' => $deliveredAt,
                    ]);
                }
            }

            // Фейк-уведомления для почтового ящика админки (первые 15 заказов)
            if ($orderNum <= 15) {
                Notification::create([
                    'user_id' => $customer?->id,
                    'order_id' => $order->id,
                    'channel' => Notification::CHANNEL_EMAIL,
                    'recipient' => $order->customer_email ?? 'guest@mebelshop.test',
                    'subject' => "MebelShop: заказ {$order->order_number} оформлен",
                    'body' => "Здравствуйте, {$order->customer_name}! Ваш заказ {$order->order_number} на сумму " . number_format((float) $order->total, 0, '.', ' ') . " ₸ принят в обработку.",
                    'type' => 'order_created',
                    'status' => Notification::STATUS_SENT,
                    'sent_at' => $createdAt,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }
    }

    /**
     * @return list<string>
     */
    private function statusChainFor(string $targetStatus, bool $isOnline): array
    {
        return match ($targetStatus) {
            Order::STATUS_NEW => [Order::STATUS_NEW],
            Order::STATUS_AWAITING_PAYMENT => [Order::STATUS_NEW, Order::STATUS_AWAITING_PAYMENT],
            Order::STATUS_PAID => [Order::STATUS_NEW, Order::STATUS_AWAITING_PAYMENT, Order::STATUS_PAID],
            Order::STATUS_CONFIRMED => $isOnline
                ? [Order::STATUS_NEW, Order::STATUS_AWAITING_PAYMENT, Order::STATUS_PAID, Order::STATUS_CONFIRMED]
                : [Order::STATUS_NEW, Order::STATUS_CONFIRMED],
            Order::STATUS_ASSEMBLING => $isOnline
                ? [Order::STATUS_NEW, Order::STATUS_AWAITING_PAYMENT, Order::STATUS_PAID, Order::STATUS_CONFIRMED, Order::STATUS_ASSEMBLING]
                : [Order::STATUS_NEW, Order::STATUS_CONFIRMED, Order::STATUS_ASSEMBLING],
            Order::STATUS_SHIPPED => $isOnline
                ? [Order::STATUS_NEW, Order::STATUS_AWAITING_PAYMENT, Order::STATUS_PAID, Order::STATUS_CONFIRMED, Order::STATUS_ASSEMBLING, Order::STATUS_SHIPPED]
                : [Order::STATUS_NEW, Order::STATUS_CONFIRMED, Order::STATUS_ASSEMBLING, Order::STATUS_SHIPPED],
            Order::STATUS_DELIVERED => $isOnline
                ? [Order::STATUS_NEW, Order::STATUS_AWAITING_PAYMENT, Order::STATUS_PAID, Order::STATUS_CONFIRMED, Order::STATUS_ASSEMBLING, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED]
                : [Order::STATUS_NEW, Order::STATUS_CONFIRMED, Order::STATUS_ASSEMBLING, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED],
            Order::STATUS_COMPLETED => $isOnline
                ? [Order::STATUS_NEW, Order::STATUS_AWAITING_PAYMENT, Order::STATUS_PAID, Order::STATUS_CONFIRMED, Order::STATUS_ASSEMBLING, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED, Order::STATUS_COMPLETED]
                : [Order::STATUS_NEW, Order::STATUS_CONFIRMED, Order::STATUS_ASSEMBLING, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED, Order::STATUS_COMPLETED],
            Order::STATUS_CANCELLED => $isOnline
                ? [Order::STATUS_NEW, Order::STATUS_AWAITING_PAYMENT, Order::STATUS_CANCELLED]
                : [Order::STATUS_NEW, Order::STATUS_CANCELLED],
            Order::STATUS_RETURNED => [Order::STATUS_NEW, Order::STATUS_AWAITING_PAYMENT, Order::STATUS_PAID, Order::STATUS_CONFIRMED, Order::STATUS_ASSEMBLING, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED, Order::STATUS_RETURNED],
            default => [Order::STATUS_NEW],
        };
    }
}

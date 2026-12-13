<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\City;
use App\Models\District;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Services\Exceptions\InsufficientStockException;
use App\Services\Order\OrderWorkflowService;
use App\Services\Support\ActivityLogger;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $rawItems = $data['order_items'] ?? [];
        $items = [];
        $subtotal = 0.0;

        foreach ($rawItems as $row) {
            $variant = ProductVariant::with('product')->find($row['product_variant_id'] ?? null);
            if (! $variant || ! $variant->product) {
                continue;
            }
            $qty = max(1, (int) ($row['quantity'] ?? 1));
            $price = (float) ($row['price'] ?? $variant->price);
            $lineTotal = round($price * $qty, 2);
            $subtotal += $lineTotal;

            $items[] = [
                'product_id' => $variant->product_id,
                'product_variant_id' => $variant->id,
                'product_name' => $variant->product->name,
                'variant_name' => $variant->name,
                'sku' => $variant->sku,
                'price' => $price,
                'quantity' => $qty,
                'services_snapshot' => [],
                'services_total' => 0,
                'total' => $lineTotal,
            ];
        }

        if ($items === []) {
            Notification::make()
                ->danger()
                ->title('Добавьте хотя бы один товар в заказ')
                ->send();
            $this->halt();
        }

        $promo = ! empty($data['promo_code_id']) ? PromoCode::find($data['promo_code_id']) : null;
        $discountAmount = 0.0;
        if ($promo && $subtotal >= (float) $promo->min_order_amount) {
            if ($promo->type === PromoCode::TYPE_PERCENT) {
                $discountAmount = round($subtotal * ((float) $promo->value / 100), 2);
                if ($promo->max_discount_amount !== null) {
                    $discountAmount = min($discountAmount, (float) $promo->max_discount_amount);
                }
            } else {
                $discountAmount = min($subtotal, (float) $promo->value);
            }
        }

        $deliveryCost = ($data['delivery_method'] ?? 'courier') === 'pickup'
            ? 0.0
            : (float) ($data['delivery_cost'] ?? 0);

        $city = ! empty($data['city_id']) ? City::find($data['city_id']) : null;
        $district = ! empty($data['district_id']) ? District::find($data['district_id']) : null;

        $orderData = [
            'user_id' => $data['user_id'] ?? null,
            'promo_code_id' => $promo?->id,
            'promo_code_snapshot' => $promo?->code,
            'payment_method' => $data['payment_method'] ?? 'cash_on_delivery',
            'delivery_method' => $data['delivery_method'] ?? 'courier',
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'customer_email' => $data['customer_email'] ?? null,
            'city_id' => $city?->id,
            'district_id' => $district?->id,
            'city_name' => $city?->name,
            'district_name' => $district?->name,
            'street' => $data['street'] ?? null,
            'building' => $data['building'] ?? null,
            'apartment' => $data['apartment'] ?? null,
            'floor' => $data['floor'] ?? null,
            'has_elevator' => (bool) ($data['has_elevator'] ?? false),
            'delivery_comment' => $data['delivery_comment'] ?? null,
            'notes' => $data['notes'] ?? null,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'delivery_cost' => $deliveryCost,
            'services_cost' => 0,
            'total' => max(0, round($subtotal - $discountAmount + $deliveryCost, 2)),
            'auto_confirm' => (bool) ($data['auto_confirm'] ?? false),
        ];

        try {
            $order = app(OrderWorkflowService::class)->createOrder($orderData, $items, Auth::user());

            ActivityLogger::log(
                'order.created_manually',
                $order,
                "Создан заказ {$order->order_number} вручную из админ-панели"
            );

            return $order;
        } catch (InsufficientStockException $e) {
            Notification::make()
                ->danger()
                ->title('Недостаточно остатка на складе')
                ->body($e->getMessage())
                ->send();
            $this->halt();
        } catch (Throwable $e) {
            Notification::make()
                ->danger()
                ->title('Не удалось создать заказ')
                ->body($e->getMessage())
                ->send();
            $this->halt();
        }

        // Unreachable after halt(), satisfies static analysis
        return new \App\Models\Order();
    }
}

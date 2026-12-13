<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\Service;
use App\Models\User;
use App\Services\Exceptions\InsufficientStockException;
use App\Services\Inventory\StockService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CartService
{
    public function __construct(
        private readonly StockService $stockService,
    ) {
    }

    public function getOrCreateCart(): Cart
    {
        if (Auth::check()) {
            return Cart::firstOrCreate(['user_id' => Auth::id()]);
        }

        if (! session()->has('_cart_session_id')) {
            session()->put('_cart_session_id', session()->getId());
        }

        $sessionId = (string) session()->get('_cart_session_id');

        return Cart::firstOrCreate([
            'session_id' => $sessionId,
            'user_id' => null,
        ]);
    }

    public function mergeGuestCartIntoUser(User $user, string $guestSessionId): void
    {
        $guestCart = Cart::with('items')
            ->where('session_id', $guestSessionId)
            ->whereNull('user_id')
            ->first();

        if (! $guestCart) {
            return;
        }

        DB::transaction(function () use ($user, $guestCart): void {
            $userCart = Cart::with('items')->firstOrCreate(['user_id' => $user->id]);

            foreach ($guestCart->items as $guestItem) {
                $services = $this->normalizeServiceIds($guestItem->selected_services ?? []);

                $existing = $userCart->items->first(function (CartItem $item) use ($guestItem, $services): bool {
                    return $item->product_id === $guestItem->product_id
                        && $item->product_variant_id === $guestItem->product_variant_id
                        && $this->normalizeServiceIds($item->selected_services ?? []) === $services;
                });

                $available = $this->stockService->getTotalAvailableQuantity(
                    $guestItem->product_id,
                    $guestItem->product_variant_id
                );

                if ($available <= 0) {
                    continue;
                }

                if ($existing) {
                    $mergedQty = min($available, $existing->quantity + $guestItem->quantity);
                    $existing->update(['quantity' => max(1, $mergedQty)]);
                } else {
                    $userCart->items()->create([
                        'product_id' => $guestItem->product_id,
                        'product_variant_id' => $guestItem->product_variant_id,
                        'quantity' => min($available, $guestItem->quantity),
                        'selected_services' => $services,
                    ]);
                }
            }

            if (! $userCart->promo_code_id && $guestCart->promo_code_id) {
                $userCart->update(['promo_code_id' => $guestCart->promo_code_id]);
            }

            $guestCart->delete();
        });
    }

    /**
     * @param  array<int, int|string>  $serviceIds
     */
    public function addItem(
        Cart $cart,
        Product $product,
        ?ProductVariant $variant,
        int $quantity,
        array $serviceIds = []
    ): CartItem {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Количество должно быть больше нуля.');
        }

        $variantId = $variant?->id;
        $available = $this->stockService->getTotalAvailableQuantity($product->id, $variantId);
        $normalizedServices = $this->normalizeServiceIds($serviceIds);

        $existing = $cart->items()
            ->where('product_id', $product->id)
            ->when(
                $variantId !== null,
                fn ($q) => $q->where('product_variant_id', $variantId),
                fn ($q) => $q->whereNull('product_variant_id')
            )
            ->get()
            ->first(fn (CartItem $item): bool => $this->normalizeServiceIds($item->selected_services ?? []) === $normalizedServices);

        $desiredQty = ($existing?->quantity ?? 0) + $quantity;
        if ($desiredQty > $available) {
            throw new InsufficientStockException(
                "Недостаточно товара на складе (доступно: {$available} шт.)."
            );
        }

        if ($existing) {
            $existing->update(['quantity' => $desiredQty]);

            return $existing->fresh();
        }

        return $cart->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variantId,
            'quantity' => $desiredQty,
            'selected_services' => $normalizedServices,
        ]);
    }

    public function updateQuantity(CartItem $item, int $quantity): CartItem
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Количество должно быть больше нуля.');
        }

        $available = $this->stockService->getTotalAvailableQuantity($item->product_id, $item->product_variant_id);
        if ($quantity > $available) {
            throw new InsufficientStockException(
                "Недостаточно товара на складе (доступно: {$available} шт.)."
            );
        }

        $item->update(['quantity' => $quantity]);

        return $item->fresh();
    }

    public function applyPromoCode(Cart $cart, ?string $code): ?PromoCode
    {
        $trimmed = strtoupper(trim((string) $code));
        if ($trimmed === '') {
            $cart->update(['promo_code_id' => null]);

            return null;
        }

        $promo = PromoCode::where('code', $trimmed)->first();
        if (! $promo || ! $promo->is_active) {
            throw new InvalidArgumentException('Промокод не найден или неактивен.');
        }

        if ($promo->starts_at && $promo->starts_at->isFuture()) {
            throw new InvalidArgumentException('Срок действия промокода ещё не начался.');
        }

        if ($promo->expires_at && $promo->expires_at->isPast()) {
            throw new InvalidArgumentException('Срок действия промокода истёк.');
        }

        if ($promo->usage_limit !== null && $promo->used_count >= $promo->usage_limit) {
            throw new InvalidArgumentException('Лимит использований промокода исчерпан.');
        }

        $summary = $this->summary($cart);
        if ($summary['subtotal'] < (float) $promo->min_order_amount) {
            $min = number_format((float) $promo->min_order_amount, 0, '.', ' ');
            throw new InvalidArgumentException("Минимальная сумма заказа для промокода: {$min} ₸.");
        }

        $cart->update(['promo_code_id' => $promo->id]);

        return $promo;
    }

    /**
     * @return array{
     *     cart: Cart,
     *     items: array<int, array<string, mixed>>,
     *     items_count: int,
     *     subtotal: float,
     *     services_cost: float,
     *     discount_amount: float,
     *     total: float,
     *     promo_code: ?PromoCode,
     *     free_delivery_threshold: float,
     *     remaining_for_free_delivery: float,
     * }
     */
    public function summary(Cart $cart): array
    {
        $cart->loadMissing([
            'promoCode',
            'items.product.images',
            'items.product.services',
            'items.variant.color',
            'items.variant.material',
        ]);

        $allServiceIds = $cart->items
            ->flatMap(fn (CartItem $item) => $item->selected_services ?? [])
            ->unique()
            ->values()
            ->all();

        $servicesMap = empty($allServiceIds)
            ? collect()
            : Service::whereIn('id', $allServiceIds)->where('is_active', true)->get()->keyBy('id');

        $subtotal = 0.0;
        $servicesCost = 0.0;
        $itemsCount = 0;
        $preparedItems = [];

        foreach ($cart->items as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }

            $variant = $item->variant;
            $unitPrice = (float) ($variant?->price ?? $product->price);
            $lineSubtotal = round($unitPrice * $item->quantity, 2);

            $productServices = $product->services->keyBy('id');
            $servicesSnapshot = [];
            $itemServicesTotal = 0.0;

            foreach ($this->normalizeServiceIds($item->selected_services ?? []) as $serviceId) {
                $srv = $servicesMap->get($serviceId);
                if (! $srv) {
                    continue;
                }
                $pivotPrice = $productServices->get($serviceId)?->pivot?->price;
                $srvPrice = (float) ($pivotPrice !== null ? $pivotPrice : $srv->price);
                $servicesSnapshot[] = [
                    'id' => $srv->id,
                    'name' => $srv->name,
                    'price' => $srvPrice,
                ];
                $itemServicesTotal += $srvPrice;
            }

            $itemServicesTotal = round($itemServicesTotal, 2);
            $lineTotal = round($lineSubtotal + $itemServicesTotal, 2);
            $availableStock = $this->stockService->getTotalAvailableQuantity($product->id, $variant?->id);

            $subtotal += $lineSubtotal;
            $servicesCost += $itemServicesTotal;
            $itemsCount += $item->quantity;

            $preparedItems[] = [
                'model' => $item,
                'product' => $product,
                'variant' => $variant,
                'unit_price' => $unitPrice,
                'quantity' => $item->quantity,
                'available_stock' => $availableStock,
                'services' => $servicesSnapshot,
                'services_total' => $itemServicesTotal,
                'line_total' => $lineTotal,
            ];
        }

        $promo = $cart->promoCode;
        $discountAmount = 0.0;

        if ($promo && $this->isPromoValidForSubtotal($promo, $subtotal)) {
            if ($promo->type === PromoCode::TYPE_PERCENT) {
                $discountAmount = round($subtotal * ((float) $promo->value / 100), 2);
                if ($promo->max_discount_amount !== null) {
                    $discountAmount = min($discountAmount, (float) $promo->max_discount_amount);
                }
            } else {
                $discountAmount = min($subtotal, (float) $promo->value);
            }
        } else {
            $promo = null;
        }

        $total = max(0.0, round($subtotal - $discountAmount + $servicesCost, 2));
        $threshold = (float) config('mebelshop.free_delivery_default_threshold', 150000.00);
        $remainingForFree = $threshold > 0 ? max(0.0, round($threshold - $subtotal, 2)) : 0.0;

        return [
            'cart' => $cart,
            'items' => $preparedItems,
            'items_count' => $itemsCount,
            'subtotal' => round($subtotal, 2),
            'services_cost' => round($servicesCost, 2),
            'discount_amount' => round($discountAmount, 2),
            'total' => $total,
            'promo_code' => $promo,
            'free_delivery_threshold' => $threshold,
            'remaining_for_free_delivery' => $remainingForFree,
        ];
    }

    public function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->update(['promo_code_id' => null]);
    }

    private function isPromoValidForSubtotal(PromoCode $promo, float $subtotal): bool
    {
        if (! $promo->is_active) {
            return false;
        }
        if ($promo->starts_at && $promo->starts_at->isFuture()) {
            return false;
        }
        if ($promo->expires_at && $promo->expires_at->isPast()) {
            return false;
        }
        if ($promo->usage_limit !== null && $promo->used_count >= $promo->usage_limit) {
            return false;
        }

        return $subtotal >= (float) $promo->min_order_amount;
    }

    /**
     * @param  array<int, int|string>  $serviceIds
     * @return list<int>
     */
    private function normalizeServiceIds(array $serviceIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $serviceIds)));
        sort($ids);

        return $ids;
    }
}

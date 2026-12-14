<?php

namespace App\Services\Inventory;

use App\Models\Order;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\Exceptions\InsufficientStockException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    public function getTotalAvailableQuantity(int $productId, ?int $variantId = null): int
    {
        $query = Stock::query()
            ->where('product_id', $productId)
            ->whereHas('warehouse', fn ($q) => $q->where('is_active', true));

        if ($variantId !== null) {
            $query->where('product_variant_id', $variantId);
        } else {
            $query->whereNull('product_variant_id');
        }

        return (int) $query->get()->sum(fn (Stock $stock) => max(0, $stock->quantity - $stock->reserved_quantity));
    }

    public function incoming(
        int $warehouseId,
        int $productId,
        ?int $variantId,
        int $quantity,
        ?int $userId = null,
        ?string $reason = null,
        ?int $orderId = null
    ): StockMovement {
        $this->assertPositiveQuantity($quantity);

        return DB::transaction(function () use ($warehouseId, $productId, $variantId, $quantity, $userId, $reason, $orderId) {
            $stock = $this->lockOrCreateStock($warehouseId, $productId, $variantId);
            $stock->quantity += $quantity;
            $stock->save();

            return StockMovement::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'order_id' => $orderId,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_INCOMING,
                'quantity' => $quantity,
                'balance_after' => $stock->quantity,
                'reason' => $reason ?? 'Приход на склад',
            ]);
        });
    }

    public function writeOff(
        int $warehouseId,
        int $productId,
        ?int $variantId,
        int $quantity,
        ?int $userId = null,
        ?string $reason = null
    ): StockMovement {
        $this->assertPositiveQuantity($quantity);

        return DB::transaction(function () use ($warehouseId, $productId, $variantId, $quantity, $userId, $reason) {
            $stock = $this->lockExistingStock($warehouseId, $productId, $variantId);
            $available = $stock->quantity - $stock->reserved_quantity;

            if ($available < $quantity) {
                throw new InsufficientStockException(
                    "Недостаточно свободного остатка для списания (доступно: {$available}, запрошено: {$quantity})."
                );
            }

            $stock->quantity -= $quantity;
            $stock->save();

            return StockMovement::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_WRITE_OFF,
                'quantity' => -$quantity,
                'balance_after' => $stock->quantity,
                'reason' => $reason ?? 'Списание со склада',
            ]);
        });
    }

    public function reserve(
        int $productId,
        ?int $variantId,
        int $quantity,
        ?int $orderId = null,
        ?int $warehouseId = null,
        ?int $userId = null,
        ?string $reason = null
    ): StockMovement {
        $this->assertPositiveQuantity($quantity);

        return DB::transaction(function () use ($productId, $variantId, $quantity, $orderId, $warehouseId, $userId, $reason) {
            $stock = $warehouseId !== null
                ? $this->lockExistingStock($warehouseId, $productId, $variantId)
                : $this->lockBestWarehouseStockForReserve($productId, $variantId, $quantity);

            $available = $stock->quantity - $stock->reserved_quantity;
            if ($available < $quantity) {
                throw new InsufficientStockException(
                    "Недостаточно товара на складе для резервирования (доступно: {$available}, запрошено: {$quantity})."
                );
            }

            $stock->reserved_quantity += $quantity;
            $stock->save();

            return StockMovement::create([
                'warehouse_id' => $stock->warehouse_id,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'order_id' => $orderId,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_RESERVE,
                'quantity' => $quantity,
                'balance_after' => $stock->quantity,
                'reason' => $reason ?? 'Резервирование под заказ',
            ]);
        });
    }

    public function releaseReserve(
        int $productId,
        ?int $variantId,
        int $quantity,
        ?int $orderId = null,
        ?int $warehouseId = null,
        ?int $userId = null,
        ?string $reason = null
    ): StockMovement {
        $this->assertPositiveQuantity($quantity);

        return DB::transaction(function () use ($productId, $variantId, $quantity, $orderId, $warehouseId, $userId, $reason) {
            $targetWarehouseId = $warehouseId ?? $this->resolveWarehouseForOrder($orderId, $productId, $variantId);
            $stock = $this->lockExistingStock($targetWarehouseId, $productId, $variantId);

            if ($stock->reserved_quantity < $quantity) {
                throw new InsufficientStockException(
                    "Нельзя снять резерв больше зарезервированного (в резерве: {$stock->reserved_quantity}, запрошено: {$quantity})."
                );
            }

            $stock->reserved_quantity -= $quantity;
            $stock->save();

            return StockMovement::create([
                'warehouse_id' => $stock->warehouse_id,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'order_id' => $orderId,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_RELEASE,
                'quantity' => -$quantity,
                'balance_after' => $stock->quantity,
                'reason' => $reason ?? 'Снятие резерва',
            ]);
        });
    }

    public function commitReserved(
        int $productId,
        ?int $variantId,
        int $quantity,
        ?int $orderId = null,
        ?int $warehouseId = null,
        ?int $userId = null,
        ?string $reason = null
    ): StockMovement {
        $this->assertPositiveQuantity($quantity);

        return DB::transaction(function () use ($productId, $variantId, $quantity, $orderId, $warehouseId, $userId, $reason) {
            $targetWarehouseId = $warehouseId ?? $this->resolveWarehouseForOrder($orderId, $productId, $variantId);
            $stock = $this->lockExistingStock($targetWarehouseId, $productId, $variantId);

            if ($stock->quantity < $quantity) {
                throw new InsufficientStockException(
                    "Недостаточно товара на складе для отгрузки (остаток: {$stock->quantity}, запрошено: {$quantity})."
                );
            }

            $releaseFromReserve = min($stock->reserved_quantity, $quantity);
            $unreservedNeeded = $quantity - $releaseFromReserve;
            $availableUnreserved = $stock->quantity - $stock->reserved_quantity;

            if ($unreservedNeeded > $availableUnreserved) {
                throw new InsufficientStockException(
                    'Остаток зарезервирован другими заказами и не может быть списан.'
                );
            }

            $stock->reserved_quantity -= $releaseFromReserve;
            $stock->quantity -= $quantity;
            $stock->save();

            return StockMovement::create([
                'warehouse_id' => $stock->warehouse_id,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'order_id' => $orderId,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_OUTGOING,
                'quantity' => -$quantity,
                'balance_after' => $stock->quantity,
                'reason' => $reason ?? 'Отгрузка (списание со склада)',
            ]);
        });
    }

    public function returnStock(
        int $warehouseId,
        int $productId,
        ?int $variantId,
        int $quantity,
        ?int $orderId = null,
        ?int $userId = null,
        ?string $reason = null
    ): StockMovement {
        $this->assertPositiveQuantity($quantity);

        return DB::transaction(function () use ($warehouseId, $productId, $variantId, $quantity, $orderId, $userId, $reason) {
            $stock = $this->lockOrCreateStock($warehouseId, $productId, $variantId);
            $stock->quantity += $quantity;
            $stock->save();

            return StockMovement::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'order_id' => $orderId,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_RETURN,
                'quantity' => $quantity,
                'balance_after' => $stock->quantity,
                'reason' => $reason ?? 'Возврат товара на склад',
            ]);
        });
    }

    /**
     * @return array{outgoing: StockMovement, incoming: StockMovement}
     */
    public function transfer(
        int $fromWarehouseId,
        int $toWarehouseId,
        int $productId,
        ?int $variantId,
        int $quantity,
        ?int $userId = null,
        ?string $reason = null
    ): array {
        $this->assertPositiveQuantity($quantity);

        if ($fromWarehouseId === $toWarehouseId) {
            throw new InvalidArgumentException('Склад-источник и склад-получатель должны отличаться.');
        }

        return DB::transaction(function () use ($fromWarehouseId, $toWarehouseId, $productId, $variantId, $quantity, $userId, $reason) {
            // Блокируем строки складов в детерминированном порядке во избежание deadlock
            if ($fromWarehouseId < $toWarehouseId) {
                $fromStock = $this->lockExistingStock($fromWarehouseId, $productId, $variantId);
                $toStock = $this->lockOrCreateStock($toWarehouseId, $productId, $variantId);
            } else {
                $toStock = $this->lockOrCreateStock($toWarehouseId, $productId, $variantId);
                $fromStock = $this->lockExistingStock($fromWarehouseId, $productId, $variantId);
            }

            $available = $fromStock->quantity - $fromStock->reserved_quantity;
            if ($available < $quantity) {
                throw new InsufficientStockException(
                    "Недостаточно свободного остатка для перемещения (доступно: {$available}, запрошено: {$quantity})."
                );
            }

            $fromStock->quantity -= $quantity;
            $fromStock->save();

            $toStock->quantity += $quantity;
            $toStock->save();

            $movementNote = $reason ?? 'Перемещение между складами';

            $outgoing = StockMovement::create([
                'warehouse_id' => $fromWarehouseId,
                'target_warehouse_id' => $toWarehouseId,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_TRANSFER,
                'quantity' => -$quantity,
                'balance_after' => $fromStock->quantity,
                'reason' => $movementNote,
            ]);

            $incoming = StockMovement::create([
                'warehouse_id' => $toWarehouseId,
                'target_warehouse_id' => $fromWarehouseId,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_TRANSFER,
                'quantity' => $quantity,
                'balance_after' => $toStock->quantity,
                'reason' => $movementNote,
            ]);

            return ['outgoing' => $outgoing, 'incoming' => $incoming];
        });
    }

    public function adjustInventory(
        int $warehouseId,
        int $productId,
        ?int $variantId,
        int $actualQuantity,
        ?int $userId = null,
        ?string $reason = null
    ): StockMovement {
        if ($actualQuantity < 0) {
            throw new InvalidArgumentException('Фактический остаток при инвентаризации не может быть отрицательным.');
        }

        return DB::transaction(function () use ($warehouseId, $productId, $variantId, $actualQuantity, $userId, $reason) {
            $stock = $this->lockOrCreateStock($warehouseId, $productId, $variantId);

            if ($actualQuantity < $stock->reserved_quantity) {
                throw new InsufficientStockException(
                    "Фактический остаток ({$actualQuantity}) не может быть меньше зарезервированного ({$stock->reserved_quantity})."
                );
            }

            $delta = $actualQuantity - $stock->quantity;
            $stock->quantity = $actualQuantity;
            $stock->save();

            return StockMovement::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_INVENTORY,
                'quantity' => $delta,
                'balance_after' => $stock->quantity,
                'reason' => $reason ?? 'Корректировка по инвентаризации',
            ]);
        });
    }

    public function reserveForOrder(Order $order, ?int $userId = null): void
    {
        DB::transaction(function () use ($order, $userId) {
            $items = $order->items()->orderBy('product_id')->orderBy('product_variant_id')->get();
            foreach ($items as $item) {
                if (! $item->product_id) {
                    continue;
                }

                $this->reserve(
                    productId: $item->product_id,
                    variantId: $item->product_variant_id,
                    quantity: $item->quantity,
                    orderId: $order->id,
                    userId: $userId,
                    reason: "Резерв под заказ {$order->order_number}",
                );
            }
        });
    }

    public function releaseForOrder(Order $order, ?int $userId = null): void
    {
        DB::transaction(function () use ($order, $userId) {
            $items = $order->items()->orderBy('product_id')->orderBy('product_variant_id')->get();
            foreach ($items as $item) {
                if (! $item->product_id) {
                    continue;
                }

                $alreadyReleased = StockMovement::where('order_id', $order->id)
                    ->where('product_id', $item->product_id)
                    ->when(
                        $item->product_variant_id !== null,
                        fn ($q) => $q->where('product_variant_id', $item->product_variant_id),
                        fn ($q) => $q->whereNull('product_variant_id')
                    )
                    ->whereIn('type', [StockMovement::TYPE_RELEASE, StockMovement::TYPE_OUTGOING])
                    ->exists();

                if ($alreadyReleased) {
                    continue;
                }

                $reservedMovement = StockMovement::where('order_id', $order->id)
                    ->where('product_id', $item->product_id)
                    ->when(
                        $item->product_variant_id !== null,
                        fn ($q) => $q->where('product_variant_id', $item->product_variant_id),
                        fn ($q) => $q->whereNull('product_variant_id')
                    )
                    ->where('type', StockMovement::TYPE_RESERVE)
                    ->latest('id')
                    ->first();

                if (! $reservedMovement) {
                    continue;
                }

                $this->releaseReserve(
                    productId: $item->product_id,
                    variantId: $item->product_variant_id,
                    quantity: $item->quantity,
                    orderId: $order->id,
                    warehouseId: $reservedMovement->warehouse_id,
                    userId: $userId,
                    reason: "Снятие резерва по заказу {$order->order_number}",
                );
            }
        });
    }

    public function deductForOrder(Order $order, ?int $userId = null): void
    {
        DB::transaction(function () use ($order, $userId) {
            $items = $order->items()->orderBy('product_id')->orderBy('product_variant_id')->get();
            foreach ($items as $item) {
                if (! $item->product_id) {
                    continue;
                }

                $this->commitReserved(
                    productId: $item->product_id,
                    variantId: $item->product_variant_id,
                    quantity: $item->quantity,
                    orderId: $order->id,
                    userId: $userId,
                    reason: "Отгрузка по заказу {$order->order_number}",
                );
            }
        });
    }

    public function returnForOrder(Order $order, ?int $userId = null): void
    {
        DB::transaction(function () use ($order, $userId) {
            $items = $order->items()->orderBy('product_id')->orderBy('product_variant_id')->get();
            foreach ($items as $item) {
                if (! $item->product_id) {
                    continue;
                }

                $warehouseId = $this->resolveWarehouseForOrder($order->id, $item->product_id, $item->product_variant_id);

                $this->returnStock(
                    warehouseId: $warehouseId,
                    productId: $item->product_id,
                    variantId: $item->product_variant_id,
                    quantity: $item->quantity,
                    orderId: $order->id,
                    userId: $userId,
                    reason: "Возврат товара по заказу {$order->order_number}",
                );
            }
        });
    }

    private function assertPositiveQuantity(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Количество должно быть больше нуля.');
        }
    }

    private function stockQuery(int $warehouseId, int $productId, ?int $variantId)
    {
        return Stock::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->when(
                $variantId !== null,
                fn ($q) => $q->where('product_variant_id', $variantId),
                fn ($q) => $q->whereNull('product_variant_id')
            );
    }

    private function lockExistingStock(int $warehouseId, int $productId, ?int $variantId): Stock
    {
        $stock = $this->stockQuery($warehouseId, $productId, $variantId)
            ->lockForUpdate()
            ->first();

        if (! $stock) {
            throw new InsufficientStockException('Запись об остатке на выбранном складе не найдена.');
        }

        return $stock;
    }

    private function lockOrCreateStock(int $warehouseId, int $productId, ?int $variantId): Stock
    {
        $stock = $this->stockQuery($warehouseId, $productId, $variantId)
            ->lockForUpdate()
            ->first();

        if ($stock) {
            return $stock;
        }

        return Stock::create([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'product_variant_id' => $variantId,
            'quantity' => 0,
            'reserved_quantity' => 0,
            'min_quantity' => 0,
        ]);
    }

    private function lockBestWarehouseStockForReserve(int $productId, ?int $variantId, int $quantity): Stock
    {
        $candidates = Stock::query()
            ->where('product_id', $productId)
            ->when(
                $variantId !== null,
                fn ($q) => $q->where('product_variant_id', $variantId),
                fn ($q) => $q->whereNull('product_variant_id')
            )
            ->whereHas('warehouse', fn ($q) => $q->where('is_active', true))
            ->join('warehouses', 'warehouses.id', '=', 'stocks.warehouse_id')
            ->orderByDesc('warehouses.is_default')
            ->orderBy('warehouses.id')
            ->select('stocks.*')
            ->lockForUpdate()
            ->get();

        foreach ($candidates as $candidate) {
            if (($candidate->quantity - $candidate->reserved_quantity) >= $quantity) {
                return $candidate;
            }
        }

        $totalAvailable = $candidates->sum(fn (Stock $s) => max(0, $s->quantity - $s->reserved_quantity));

        throw new InsufficientStockException(
            "Недостаточно товара на складе (доступно: {$totalAvailable}, запрошено: {$quantity})."
        );
    }

    private function resolveWarehouseForOrder(?int $orderId, int $productId, ?int $variantId): int
    {
        if ($orderId !== null) {
            $movement = StockMovement::query()
                ->where('order_id', $orderId)
                ->where('product_id', $productId)
                ->when(
                    $variantId !== null,
                    fn ($q) => $q->where('product_variant_id', $variantId),
                    fn ($q) => $q->whereNull('product_variant_id')
                )
                ->whereIn('type', [StockMovement::TYPE_RESERVE, StockMovement::TYPE_OUTGOING])
                ->latest('id')
                ->first();

            if ($movement) {
                return $movement->warehouse_id;
            }
        }

        $defaultId = Warehouse::where('is_default', true)->value('id')
            ?? Warehouse::where('is_active', true)->value('id');

        if (! $defaultId) {
            throw new InsufficientStockException('В системе не настроен ни один активный склад.');
        }

        return (int) $defaultId;
    }
}

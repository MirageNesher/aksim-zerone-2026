<?php

namespace Tests\Feature\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\Exceptions\InsufficientStockException;
use App\Services\Inventory\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_operations_and_non_negative_guarantees(): void
    {
        $wh1 = Warehouse::create(['name' => 'Алматы', 'code' => 'WH-ALA', 'is_active' => true, 'is_default' => true]);
        $wh2 = Warehouse::create(['name' => 'Астана', 'code' => 'WH-AST', 'is_active' => true, 'is_default' => false]);
        $cat = Category::create(['name' => 'Кровати', 'slug' => 'krovati']);
        $product = Product::create([
            'category_id' => $cat->id,
            'name' => 'Кровать Нордик',
            'slug' => 'krovat-nordik',
            'sku' => 'KR-1',
            'price' => 150000,
            'status' => Product::STATUS_ACTIVE,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => '160x200',
            'sku' => 'KR-1-V1',
            'price' => 150000,
        ]);

        $stockService = app(StockService::class);

        // Приход
        $stockService->incoming($wh1->id, $product->id, $variant->id, 10);
        // Резерв 3
        $stockService->reserve($product->id, $variant->id, 3, null, $wh1->id);
        // Перемещение 4 на wh2 (доступно 7 -> ок)
        $stockService->transfer($wh1->id, $wh2->id, $product->id, $variant->id, 4);

        $stock1 = Stock::where('warehouse_id', $wh1->id)->where('product_variant_id', $variant->id)->firstOrFail();
        $stock2 = Stock::where('warehouse_id', $wh2->id)->where('product_variant_id', $variant->id)->firstOrFail();

        $this->assertSame(6, $stock1->quantity);
        $this->assertSame(3, $stock1->reserved_quantity);
        $this->assertSame(4, $stock2->quantity);

        // Запрет резервирования сверх свободного остатка
        $this->expectException(InsufficientStockException::class);
        $stockService->reserve($product->id, $variant->id, 4, null, $wh1->id);
    }

    public function test_write_off_inventory_release_commit_and_return(): void
    {
        $wh = Warehouse::create(['name' => 'Алматы', 'code' => 'WH-ALA', 'is_active' => true, 'is_default' => true]);
        $cat = Category::create(['name' => 'Столы', 'slug' => 'stoly']);
        $product = Product::create([
            'category_id' => $cat->id,
            'name' => 'Стол Лофт',
            'slug' => 'stol-loft',
            'sku' => 'ST-1',
            'price' => 90000,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $stockService = app(StockService::class);
        $stockService->incoming($wh->id, $product->id, null, 8);
        $stockService->writeOff($wh->id, $product->id, null, 2);
        $stockService->reserve($product->id, null, 2, null, $wh->id);
        $stockService->commitReserved($product->id, null, 2, null, $wh->id);
        $stockService->returnStock($wh->id, $product->id, null, 1);
        $stockService->adjustInventory($wh->id, $product->id, null, 7);

        $stock = Stock::where('warehouse_id', $wh->id)->where('product_id', $product->id)->firstOrFail();
        $this->assertSame(7, $stock->quantity);
        $this->assertSame(0, $stock->reserved_quantity);
        $this->assertSame(6, StockMovement::count());
    }
}

<?php

namespace Tests\Feature\Storefront;

use App\Models\Banner;
use App\Models\Category;
use App\Models\City;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Room;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalogItem(array $productOverrides = [], int $stock = 5): array
    {
        $city = City::firstOrCreate(
            ['slug' => 'almaty'],
            ['name' => 'Алматы', 'delivery_base_price' => 5000, 'is_active' => true]
        );

        $warehouse = Warehouse::firstOrCreate(
            ['code' => 'WH-MAIN'],
            ['name' => 'Основной', 'city_id' => $city->id, 'is_active' => true, 'is_default' => true]
        );

        $category = Category::firstOrCreate(
            ['slug' => 'divany'],
            ['name' => 'Диваны', 'is_active' => true]
        );

        $product = Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Диван Нордик',
            'slug' => 'divan-nordik-' . uniqid(),
            'sku' => 'SKU-' . uniqid(),
            'price' => 120000,
            'status' => Product::STATUS_ACTIVE,
        ], $productOverrides));

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Серый велюр',
            'sku' => $product->sku . '-V1',
            'price' => $product->price,
            'is_default' => true,
            'is_active' => true,
        ]);

        if ($stock > 0) {
            app(StockService::class)->incoming($warehouse->id, $product->id, $variant->id, $stock);
        }

        return compact('city', 'warehouse', 'category', 'product', 'variant');
    }

    public function test_home_page_renders_with_banners_categories_hits_and_rooms(): void
    {
        Banner::create([
            'title' => 'Весенняя распродажа',
            'position' => 'hero',
            'image_desktop' => 'banners/spring.jpg',
            'is_active' => true,
        ]);

        Room::create(['name' => 'Гостиная', 'slug' => 'gostinaya', 'is_active' => true]);
        $this->seedCatalogItem(['name' => 'Диван Хит', 'is_hit' => true, 'is_new' => true]);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Весенняя распродажа');
        $response->assertSee('Диван Хит');
        $response->assertSee('Гостиная');
    }

    public function test_catalog_page_filters_by_category_price_and_in_stock(): void
    {
        $inStock = $this->seedCatalogItem(['name' => 'Диван В Наличии', 'price' => 50000], 3);
        $this->seedCatalogItem(['name' => 'Диван Дорогой', 'price' => 250000], 3);
        $this->seedCatalogItem(['name' => 'Диван Нет На Складе', 'price' => 55000], 0);

        $response = $this->get(route('catalog.index', [
            'categorySlug' => $inStock['category']->slug,
            'price_max' => 100000,
            'in_stock' => 1,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Диван В Наличии');
        $response->assertDontSee('Диван Дорогой');
        $response->assertDontSee('Диван Нет На Складе');
    }

    public function test_catalog_page_search_and_sort_by_price(): void
    {
        $this->seedCatalogItem(['name' => 'Кресло Альфа', 'price' => 30000]);
        $this->seedCatalogItem(['name' => 'Диван Бета', 'price' => 90000]);

        $response = $this->get(route('catalog.index', ['q' => 'Альфа', 'sort' => 'price_asc']));

        $response->assertStatus(200);
        $response->assertSee('Кресло Альфа');
        $response->assertDontSee('Диван Бета');
    }

    public function test_product_page_renders_and_increments_views_count(): void
    {
        $data = $this->seedCatalogItem(['name' => 'Шкаф Лофт']);
        $product = $data['product'];

        $response = $this->get(route('product.show', $product->slug));

        $response->assertStatus(200);
        $response->assertSee('Шкаф Лофт');
        $this->assertSame(1, $product->fresh()->views_count);
    }

    public function test_search_suggest_returns_matching_products_json(): void
    {
        $this->seedCatalogItem(['name' => 'Стол Дубовый', 'sku' => 'TBL-001']);
        $this->seedCatalogItem(['name' => 'Стул Сосна', 'sku' => 'CHR-002']);

        $response = $this->getJson(route('search.suggest', ['q' => 'Стол']));

        $response->assertStatus(200)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.name', 'Стол Дубовый');
    }

    public function test_delivery_calculate_returns_cost_json(): void
    {
        $data = $this->seedCatalogItem(['price' => 40000]);

        $response = $this->getJson(route('delivery.calculate', [
            'city_id' => $data['city']->id,
            'product_id' => $data['product']->id,
            'delivery_method' => 'courier',
        ]));

        $response->assertStatus(200)->assertJsonStructure(['cost']);
    }

    public function test_guest_can_submit_review_for_moderation(): void
    {
        $data = $this->seedCatalogItem();
        $product = $data['product'];

        $response = $this->post(route('reviews.store', $product), [
            'author_name' => 'Алексей',
            'rating' => 5,
            'comment' => 'Отличный диван!',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id,
            'author_name' => 'Алексей',
            'rating' => 5,
            'status' => Review::STATUS_PENDING,
            'is_verified_purchase' => false,
        ]);
    }

    public function test_verified_purchase_flag_set_when_user_has_delivered_order(): void
    {
        $data = $this->seedCatalogItem();
        $product = $data['product'];
        $user = User::factory()->create();

        $order = Order::create([
            'order_number' => 'MS-VERIFIED-1',
            'user_id' => $user->id,
            'status' => Order::STATUS_DELIVERED,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'delivery_method' => 'courier',
            'delivery_status' => 'delivered',
            'customer_name' => $user->name,
            'customer_phone' => '+77010000000',
            'subtotal' => 120000,
            'discount_amount' => 0,
            'delivery_cost' => 0,
            'services_cost' => 0,
            'total' => 120000,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => $data['variant']->id,
            'product_name' => $product->name,
            'sku' => $data['variant']->sku,
            'price' => 120000,
            'quantity' => 1,
            'services_total' => 0,
            'total' => 120000,
        ]);

        $this->actingAs($user)->post(route('reviews.store', $product), [
            'rating' => 5,
            'comment' => 'Покупкой доволен',
        ])->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
            'is_verified_purchase' => true,
        ]);
    }

    public function test_user_can_subscribe_to_stock_notification(): void
    {
        $data = $this->seedCatalogItem([], 0);
        $product = $data['product'];

        $response = $this->post(route('stock.subscribe', $product), [
            'email' => 'waitlist@example.test',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('stock_subscriptions', [
            'product_id' => $product->id,
            'email' => 'waitlist@example.test',
            'status' => 'pending',
        ]);
    }

    public function test_cms_page_renders_and_inactive_page_returns_404(): void
    {
        Page::create([
            'title' => 'О компании',
            'slug' => 'about',
            'content' => '<p>Мы делаем мебель.</p>',
            'is_active' => true,
        ]);

        Page::create([
            'title' => 'Черновик',
            'slug' => 'draft-page',
            'content' => '<p>Скрыто</p>',
            'is_active' => false,
        ]);

        $this->get(route('pages.show', 'about'))
            ->assertStatus(200)
            ->assertSee('О компании');

        $this->get(route('pages.show', 'draft-page'))->assertStatus(404);
    }
}

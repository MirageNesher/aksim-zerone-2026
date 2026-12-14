<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\DemoIntegrations;
use App\Filament\Pages\Mailbox;
use App\Filament\Resources\CategoryResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\OrderResource\Pages\CreateOrder;
use App\Filament\Resources\OrderResource\Pages\ViewOrder;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Filament\Resources\ReviewResource;
use App\Filament\Resources\ReviewResource\Pages\ManageReviews;
use App\Filament\Resources\StockResource;
use App\Filament\Resources\StockResource\Pages\ListStocks;
use App\Filament\Widgets\AttentionNeededWidget;
use App\Filament\Widgets\SalesChartWidget;
use App\Filament\Widgets\SalesStatsOverviewWidget;
use App\Models\Category;
use App\Models\City;
use App\Models\Notification as AppNotification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use App\Services\Order\OrderWorkflowService;
use App\Services\Support\FakeIntegrationRunner;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function seedFixture(): array
    {
        $admin = User::factory()->create(['email' => 'admin@mebelshop.test', 'role' => User::ROLE_ADMIN, 'is_active' => true]);
        $manager = User::factory()->create(['email' => 'manager@mebelshop.test', 'role' => User::ROLE_MANAGER, 'is_active' => true]);
        $storekeeper = User::factory()->create(['email' => 'stock@mebelshop.test', 'role' => User::ROLE_STOREKEEPER, 'is_active' => true]);
        $customer = User::factory()->create(['email' => 'client@mebelshop.test', 'role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $inactiveAdmin = User::factory()->create(['email' => 'inactive@mebelshop.test', 'role' => User::ROLE_ADMIN, 'is_active' => false]);

        $city = City::create([
            'name' => 'Алматы',
            'slug' => 'almaty',
            'delivery_base_price' => 5000,
            'free_delivery_threshold' => 150000,
            'is_active' => true,
        ]);

        $wh1 = Warehouse::create([
            'name' => 'Склад Алматы',
            'code' => 'WH-ALA',
            'city_id' => $city->id,
            'is_active' => true,
            'is_default' => true,
        ]);

        $wh2 = Warehouse::create([
            'name' => 'Склад Астана',
            'code' => 'WH-AST',
            'city_id' => $city->id,
            'is_active' => true,
            'is_default' => false,
        ]);

        $category = Category::create([
            'name' => 'Диваны',
            'slug' => 'divany',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Диван Норд',
            'slug' => 'divan-nord',
            'sku' => 'DN-001',
            'price' => 180000,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Серый велюр',
            'sku' => 'DN-001-GRY',
            'price' => 180000,
            'is_default' => true,
            'is_active' => true,
        ]);

        app(StockService::class)->incoming($wh1->id, $product->id, $variant->id, 10, $admin->id);

        return compact('admin', 'manager', 'storekeeper', 'customer', 'inactiveAdmin', 'city', 'wh1', 'wh2', 'category', 'product', 'variant');
    }

    public function test_panel_access_is_restricted_by_role(): void
    {
        $f = $this->seedFixture();
        $panel = Filament::getPanel('admin');

        $this->assertTrue($f['admin']->canAccessPanel($panel));
        $this->assertTrue($f['manager']->canAccessPanel($panel));
        $this->assertTrue($f['storekeeper']->canAccessPanel($panel));
        $this->assertFalse($f['customer']->canAccessPanel($panel));
        $this->assertFalse($f['inactiveAdmin']->canAccessPanel($panel));

        $this->actingAs($f['customer'])->get('/admin')->assertForbidden();
        $this->actingAs($f['inactiveAdmin'])->get('/admin')->assertForbidden();

        // Admin: full access
        $adminRoutes = [
            '/admin', '/admin/orders', '/admin/orders/create', '/admin/products', '/admin/products/create',
            '/admin/categories', '/admin/colors', '/admin/materials', '/admin/manufacturers',
            '/admin/collections', '/admin/rooms', '/admin/attributes', '/admin/services',
            '/admin/warehouses', '/admin/stocks', '/admin/stock-movements',
            '/admin/users', '/admin/promo-codes', '/admin/reviews', '/admin/banners',
            '/admin/pages', '/admin/activity-logs', '/admin/settings',
            '/admin/mailbox', '/admin/integration-logs', '/admin/demo-integrations',
        ];
        foreach ($adminRoutes as $url) {
            $this->actingAs($f['admin'])->get($url)->assertOk();
        }

        // Manager: orders, customers, reviews, read-only catalog & stock; no settings/integrations/promo/content/create product
        foreach (['/admin', '/admin/orders', '/admin/orders/create', '/admin/products', '/admin/categories', '/admin/stocks', '/admin/warehouses', '/admin/stock-movements', '/admin/users', '/admin/reviews'] as $url) {
            $this->actingAs($f['manager'])->get($url)->assertOk();
        }
        foreach (['/admin/products/create', '/admin/categories/create', '/admin/promo-codes', '/admin/banners', '/admin/pages', '/admin/activity-logs', '/admin/settings', '/admin/mailbox', '/admin/integration-logs', '/admin/demo-integrations'] as $url) {
            $this->actingAs($f['manager'])->get($url)->assertForbidden();
        }

        // Storekeeper: stock & orders view/assemble/ship only
        foreach (['/admin', '/admin/orders', '/admin/stocks', '/admin/warehouses', '/admin/stock-movements'] as $url) {
            $this->actingAs($f['storekeeper'])->get($url)->assertOk();
        }
        foreach (['/admin/orders/create', '/admin/products', '/admin/categories', '/admin/users', '/admin/reviews', '/admin/promo-codes', '/admin/settings', '/admin/mailbox', '/admin/integration-logs'] as $url) {
            $this->actingAs($f['storekeeper'])->get($url)->assertForbidden();
        }
    }

    public function test_dashboard_widgets_and_navigation_badges(): void
    {
        $f = $this->seedFixture();

        /** @var OrderWorkflowService $workflow */
        $workflow = app(OrderWorkflowService::class);
        $workflow->createOrder([
            'user_id' => $f['customer']->id,
            'payment_method' => 'cash_on_delivery',
            'delivery_method' => 'courier',
            'customer_name' => 'Тест Клиент',
            'customer_phone' => '+7 700 000 00 00',
            'subtotal' => 180000,
            'total' => 180000,
        ], [[
            'product_id' => $f['product']->id,
            'product_variant_id' => $f['variant']->id,
            'product_name' => $f['product']->name,
            'variant_name' => $f['variant']->name,
            'sku' => $f['variant']->sku,
            'price' => 180000,
            'quantity' => 1,
            'services_total' => 0,
            'total' => 180000,
        ]], $f['manager']);

        Review::create([
            'product_id' => $f['product']->id,
            'user_id' => $f['customer']->id,
            'author_name' => 'Тест',
            'rating' => 5,
            'comment' => 'Отличный диван',
            'status' => Review::STATUS_PENDING,
        ]);

        Stock::where('warehouse_id', $f['wh1']->id)->update(['min_quantity' => 20]);

        $this->actingAs($f['admin']);
        $this->assertSame('1', OrderResource::getNavigationBadge());
        $this->assertSame('1', ReviewResource::getNavigationBadge());
        $this->assertSame('1', StockResource::getNavigationBadge());

        Livewire::test(SalesStatsOverviewWidget::class)->assertOk()->assertSee('Выручка (30 дней)');
        Livewire::test(SalesChartWidget::class)->assertOk();
        Livewire::test(AttentionNeededWidget::class)->assertOk()->assertSee('Требует внимания');

        $this->actingAs($f['storekeeper']);
        $this->assertFalse(SalesStatsOverviewWidget::canView());
        $this->assertFalse(SalesChartWidget::canView());
        Livewire::test(AttentionNeededWidget::class)->assertOk()->assertSee('Заказы на сборку и отгрузку');
    }

    public function test_order_creation_workflow_shipment_refund_and_invoice(): void
    {
        $f = $this->seedFixture();

        // Manual order creation via CreateOrder page
        $this->actingAs($f['manager']);
        Livewire::test(CreateOrder::class)
            ->fillForm([
                'customer_name' => 'Алия Тестова',
                'customer_phone' => '+7 701 555 44 33',
                'customer_email' => 'aliya@mebelshop.test',
                'payment_method' => 'cash_on_delivery',
                'delivery_method' => 'courier',
                'auto_confirm' => true,
                'city_id' => $f['city']->id,
                'delivery_cost' => 5000,
                'street' => 'ул. Абая',
                'building' => '10',
                'order_items' => [
                    [
                        'product_variant_id' => $f['variant']->id,
                        'quantity' => 2,
                        'price' => 180000,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $order = Order::where('customer_name', 'Алия Тестова')->firstOrFail();
        $this->assertSame(Order::STATUS_CONFIRMED, $order->status);
        $this->assertSame(2, Stock::where('warehouse_id', $f['wh1']->id)->first()->reserved_quantity);

        // Manager cannot transition confirmed -> assembling, only storekeeper or admin can
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionHidden('transition_assembling')
            ->assertActionVisible('transition_cancelled');

        // Storekeeper transitions confirmed -> assembling -> shipped (creates shipment + deducts stock)
        $this->actingAs($f['storekeeper']);
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionVisible('transition_assembling')
            ->assertActionHidden('transition_cancelled')
            ->callAction('transition_assembling', ['comment' => 'Взяли в сборку'])
            ->assertHasNoActionErrors();

        $order->refresh();
        $this->assertSame(Order::STATUS_ASSEMBLING, $order->status);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionVisible('transition_shipped')
            ->callAction('transition_shipped', ['comment' => 'Передано курьеру']);

        $order->refresh();
        $this->assertSame(Order::STATUS_SHIPPED, $order->status);
        $this->assertNotNull($order->latestShipment?->tracking_number);
        $this->assertStringStartsWith('FD-KZ-', $order->latestShipment->tracking_number);
        $this->assertSame(8, Stock::where('warehouse_id', $f['wh1']->id)->first()->quantity);

        // Printable invoice check
        $this->get(route('admin.orders.invoice', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Алия Тестова');

        $this->actingAs($f['customer'])
            ->get(route('admin.orders.invoice', $order))
            ->assertForbidden();

        // Fake refund action on paid order
        Payment::create([
            'order_id' => $order->id,
            'transaction_id' => 'FP-TXN-TEST-1',
            'driver' => 'fake',
            'method' => 'card',
            'status' => Payment::STATUS_PAID,
            'amount' => $order->total,
            'paid_at' => now(),
        ]);

        $this->actingAs($f['manager']);
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionVisible('create_fake_refund')
            ->callAction('create_fake_refund', [
                'amount' => 50000,
                'reason' => 'Частичная компенсация',
            ]);

        $this->assertSame(Payment::STATUS_PARTIALLY_REFUNDED, $order->payments()->first()->status);
    }

    public function test_stock_operations_and_soft_delete_restore(): void
    {
        $f = $this->seedFixture();
        $stock = Stock::where('warehouse_id', $f['wh1']->id)->firstOrFail();

        $this->actingAs($f['storekeeper']);
        Livewire::test(ListStocks::class)
            ->callTableAction('incoming', $stock, ['quantity' => 5, 'reason' => 'Приход тест'])
            ->callTableAction('write_off', $stock, ['quantity' => 2, 'reason' => 'Брак'])
            ->callTableAction('transfer', $stock, [
                'target_warehouse_id' => $f['wh2']->id,
                'quantity' => 3,
                'reason' => 'В Астану',
            ])
            ->callTableAction('adjust_inventory', $stock, [
                'actual_quantity' => 12,
                'reason' => 'Пересчёт',
            ]);

        $this->assertSame(12, $stock->fresh()->quantity);
        $this->assertSame(3, Stock::where('warehouse_id', $f['wh2']->id)->firstOrFail()->quantity);
        $this->assertTrue(StockMovement::where('type', StockMovement::TYPE_INVENTORY)->exists());

        // Soft delete and restore on Product
        $this->actingAs($f['admin']);
        Livewire::test(ListProducts::class)
            ->callTableAction('delete', $f['product']);

        $this->assertSoftDeleted($f['product']);

        Livewire::test(ListProducts::class)
            ->filterTable('trashed', false)
            ->callTableAction('restore', $f['product']->fresh());

        $this->assertNotSoftDeleted($f['product']);
    }

    public function test_review_moderation_mailbox_and_error_mode_toggle(): void
    {
        $f = $this->seedFixture();

        $review = Review::create([
            'product_id' => $f['product']->id,
            'user_id' => $f['customer']->id,
            'author_name' => 'Данияр',
            'rating' => 5,
            'comment' => 'Супер мебель!',
            'status' => Review::STATUS_PENDING,
        ]);

        $this->actingAs($f['manager']);
        Livewire::test(ManageReviews::class)
            ->callTableAction('approve', $review);

        $this->assertSame(Review::STATUS_APPROVED, $review->fresh()->status);
        $this->assertSame(1, $f['product']->fresh()->reviews_count);

        AppNotification::create([
            'channel' => AppNotification::CHANNEL_EMAIL,
            'recipient' => 'client@mebelshop.test',
            'subject' => 'Заказ подтверждён',
            'body' => 'Ваш заказ подтверждён.',
            'status' => AppNotification::STATUS_SENT,
            'sent_at' => now(),
        ]);

        $this->actingAs($f['admin']);
        Livewire::test(Mailbox::class)
            ->assertOk()
            ->assertSee('Заказ подтверждён');

        Livewire::test(DemoIntegrations::class)
            ->fillForm(['fake_services_error_mode' => true])
            ->assertSet('fake_services_error_mode', true);

        $this->assertTrue(app(FakeIntegrationRunner::class)->isErrorModeEnabled());
    }
}

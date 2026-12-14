<?php

namespace Tests\Feature\Services;

use App\Models\Category;
use App\Models\City;
use App\Models\District;
use App\Models\IntegrationLog;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Delivery\DeliveryProviderInterface;
use App\Services\Exceptions\InvalidOrderTransitionException;
use App\Services\Inventory\StockService;
use App\Services\Order\OrderWorkflowService;
use App\Services\Payment\FakePaymentGateway;
use App\Services\Payment\PaymentGatewayInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderWorkflowAndServicesTest extends TestCase
{
    use RefreshDatabase;

    private function seedBasicData(): array
    {
        $city = City::create([
            'name' => 'Алматы',
            'slug' => 'almaty',
            'delivery_base_price' => 5000,
            'free_delivery_threshold' => 150000,
        ]);
        $district = District::create([
            'city_id' => $city->id,
            'name' => 'Бостандыкский',
            'delivery_price' => 4500,
        ]);
        $warehouse = Warehouse::create([
            'name' => 'Основной',
            'code' => 'WH-ALA',
            'city_id' => $city->id,
            'is_active' => true,
            'is_default' => true,
        ]);
        $category = Category::create(['name' => 'Шкафы', 'slug' => 'shkafy']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Шкаф Осло',
            'slug' => 'shkaf-oslo',
            'sku' => 'SH-1',
            'price' => 200000,
            'status' => Product::STATUS_ACTIVE,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Белый',
            'sku' => 'SH-1-V1',
            'price' => 200000,
        ]);
        app(StockService::class)->incoming($warehouse->id, $product->id, $variant->id, 5);
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);

        return compact('city', 'district', 'warehouse', 'product', 'variant', 'manager');
    }

    public function test_full_order_lifecycle_updates_stock_shipment_history_and_notifications(): void
    {
        $data = $this->seedBasicData();
        /** @var OrderWorkflowService $workflow */
        $workflow = app(OrderWorkflowService::class);
        /** @var DeliveryProviderInterface $delivery */
        $delivery = app(DeliveryProviderInterface::class);

        $calc = $delivery->calculate([
            'city_id' => $data['city']->id,
            'district_id' => $data['district']->id,
            'subtotal' => 100000,
        ]);
        $this->assertTrue($calc['success']);
        $this->assertEquals(4500.00, $calc['cost']);

        $order = $workflow->createOrder([
            'payment_method' => 'online',
            'delivery_method' => 'courier',
            'customer_name' => 'Алия',
            'customer_phone' => '+7 701 555 44 33',
            'customer_email' => 'aliya@example.test',
            'city_id' => $data['city']->id,
            'city_name' => 'Алматы',
            'subtotal' => 200000,
            'total' => 200000,
        ], [[
            'product_id' => $data['product']->id,
            'product_variant_id' => $data['variant']->id,
            'product_name' => $data['product']->name,
            'variant_name' => $data['variant']->name,
            'sku' => $data['variant']->sku,
            'price' => 200000,
            'quantity' => 2,
            'services_total' => 0,
            'total' => 400000,
        ]]);

        $stock = Stock::firstOrFail();
        $this->assertSame(Order::STATUS_AWAITING_PAYMENT, $order->status);
        $this->assertSame(5, $stock->quantity);
        $this->assertSame(2, $stock->reserved_quantity);

        // Оплата, подтверждение, комплектация, отгрузка
        app(PaymentGatewayInterface::class)->createPayment($order, [
            'card_number' => FakePaymentGateway::CARD_SUCCESS,
            'skip_3ds' => true,
        ]);

        $order = $workflow->transition($order->fresh(), Order::STATUS_CONFIRMED, $data['manager']);
        $order = $workflow->transition($order, Order::STATUS_ASSEMBLING, $data['manager']);
        $order = $workflow->transition($order, Order::STATUS_SHIPPED, $data['manager']);

        $stock->refresh();
        $this->assertSame(3, $stock->quantity);
        $this->assertSame(0, $stock->reserved_quantity);

        $shipment = $order->shipments()->first();
        $this->assertNotNull($shipment);
        $this->assertMatchesRegularExpression('/^FD-KZ-\d{8}$/', $shipment->tracking_number);

        $order = $workflow->transition($order, Order::STATUS_DELIVERED, $data['manager']);
        $order = $workflow->transition($order, Order::STATUS_COMPLETED, $data['manager']);

        $this->assertSame(Order::STATUS_COMPLETED, $order->status);
        $this->assertGreaterThanOrEqual(8, $order->statusHistory()->count());
        $this->assertGreaterThan(0, Notification::where('order_id', $order->id)->count());
    }

    public function test_invalid_transition_is_blocked(): void
    {
        $data = $this->seedBasicData();
        $workflow = app(OrderWorkflowService::class);

        $order = $workflow->createOrder([
            'payment_method' => 'cash_on_delivery',
            'delivery_method' => 'courier',
            'customer_name' => 'Тест',
            'customer_phone' => '+7 701 000 00 00',
            'subtotal' => 200000,
            'total' => 200000,
        ], [[
            'product_id' => $data['product']->id,
            'product_variant_id' => $data['variant']->id,
            'product_name' => $data['product']->name,
            'variant_name' => $data['variant']->name,
            'sku' => $data['variant']->sku,
            'price' => 200000,
            'quantity' => 1,
            'services_total' => 0,
            'total' => 200000,
        ]]);

        $this->expectException(InvalidOrderTransitionException::class);
        $workflow->transition($order, Order::STATUS_DELIVERED);
    }

    public function test_error_mode_does_not_crash_order_creation_and_expired_command_cancels_orders(): void
    {
        $data = $this->seedBasicData();
        config(['mebelshop.fake_error_mode' => true]);

        $workflow = app(OrderWorkflowService::class);

        // Создание заказа не должно падать при FAKE_SERVICES_ERROR_MODE=true
        $order = $workflow->createOrder([
            'payment_method' => 'online',
            'delivery_method' => 'courier',
            'customer_name' => 'Тест Сбой',
            'customer_phone' => '+7 701 222 33 44',
            'customer_email' => 'failmode@example.test',
            'subtotal' => 200000,
            'total' => 200000,
        ], [[
            'product_id' => $data['product']->id,
            'product_variant_id' => $data['variant']->id,
            'product_name' => $data['product']->name,
            'variant_name' => $data['variant']->name,
            'sku' => $data['variant']->sku,
            'price' => 200000,
            'quantity' => 2,
            'services_total' => 0,
            'total' => 400000,
        ]]);

        $this->assertSame(Order::STATUS_AWAITING_PAYMENT, $order->status);
        $this->assertGreaterThan(0, IntegrationLog::where('status', IntegrationLog::STATUS_ERROR)->count());

        // Симулируем истечение 30 минут и запускаем команду автоотмены
        config(['mebelshop.fake_error_mode' => false]);
        $order->update(['payment_expires_at' => now()->subMinute()]);

        $this->artisan('orders:cancel-expired')->assertExitCode(0);

        $stock = Stock::firstOrFail();
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(5, $stock->quantity);
        $this->assertSame(0, $stock->reserved_quantity);
    }
}

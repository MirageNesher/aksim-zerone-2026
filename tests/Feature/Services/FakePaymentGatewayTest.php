<?php

namespace Tests\Feature\Services;

use App\Models\Category;
use App\Models\City;
use App\Models\IntegrationLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use App\Services\Order\OrderWorkflowService;
use App\Services\Payment\FakePaymentGateway;
use App\Services\Payment\PaymentGatewayInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FakePaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    private function createAwaitingPaymentOrder(): Order
    {
        $city = City::create([
            'name' => 'Алматы',
            'slug' => 'almaty',
            'delivery_base_price' => 5000,
        ]);

        $warehouse = Warehouse::create([
            'name' => 'Основной',
            'code' => 'WH-1',
            'city_id' => $city->id,
            'is_active' => true,
            'is_default' => true,
        ]);

        $category = Category::create([
            'name' => 'Диваны',
            'slug' => 'divany',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Диван Тест',
            'slug' => 'divan-test',
            'sku' => 'MB-TST-1',
            'price' => 100000,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Серый',
            'sku' => 'MB-TST-1-V1',
            'price' => 100000,
        ]);

        app(StockService::class)->incoming($warehouse->id, $product->id, $variant->id, 10);

        return app(OrderWorkflowService::class)->createOrder([
            'payment_method' => 'online',
            'delivery_method' => 'courier',
            'customer_name' => 'Иван Иванов',
            'customer_phone' => '+7 701 111 22 33',
            'customer_email' => 'ivan@example.test',
            'city_id' => $city->id,
            'city_name' => 'Алматы',
            'subtotal' => 100000,
            'discount_amount' => 0,
            'delivery_cost' => 0,
            'services_cost' => 0,
            'total' => 100000,
        ], [[
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'sku' => $variant->sku,
            'price' => 100000,
            'quantity' => 1,
            'services_total' => 0,
            'total' => 100000,
        ]]);
    }

    public function test_test_cards_behavior_and_3ds_attempts(): void
    {
        $order = $this->createAwaitingPaymentOrder();
        /** @var PaymentGatewayInterface $gateway */
        $gateway = app(PaymentGatewayInterface::class);

        // Отказ банка
        $declined = $gateway->createPayment($order, ['card_number' => FakePaymentGateway::CARD_BANK_DECLINED]);
        $this->assertFalse($declined['success']);
        $this->assertSame('Отказано банком', $declined['message']);

        // Недостаточно средств
        $insufficient = $gateway->createPayment($order, ['card_number' => FakePaymentGateway::CARD_INSUFFICIENT_FUNDS]);
        $this->assertFalse($insufficient['success']);
        $this->assertSame('Недостаточно средств', $insufficient['message']);

        // Любая другая карта
        $invalid = $gateway->createPayment($order, ['card_number' => '5100 1234 5678 9999']);
        $this->assertFalse($invalid['success']);
        $this->assertSame('Неверные данные карты', $invalid['message']);

        // 3DS: 3 неверные попытки блокируют платёж
        $okInit = $gateway->createPayment($order, ['card_number' => '4242 4242 4242 4242']);
        $this->assertTrue($okInit['success']);
        $this->assertTrue($okInit['requires_3ds']);
        /** @var Payment $paymentToFail */
        $paymentToFail = $okInit['payment'];

        $this->assertSame(2, $gateway->verify3ds($paymentToFail->fresh(), '0000')['attempts_left']);
        $this->assertSame(1, $gateway->verify3ds($paymentToFail->fresh(), '1111')['attempts_left']);
        $third = $gateway->verify3ds($paymentToFail->fresh(), '9999');
        $this->assertFalse($third['success']);
        $this->assertSame(0, $third['attempts_left']);
        $this->assertSame(Payment::STATUS_FAILED, $paymentToFail->fresh()->status);

        // Успешная оплата с 3DS-кодом 1234
        $okInit2 = $gateway->createPayment($order, ['card_number' => '4242 4242 4242 4242']);
        $verified = $gateway->verify3ds($okInit2['payment'], '1234');
        $this->assertTrue($verified['success']);
        $this->assertSame(Payment::STATUS_PAID, $okInit2['payment']->fresh()->status);
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertGreaterThanOrEqual(7, IntegrationLog::where('service', 'payment')->count());
    }

    public function test_webhook_callback_and_partial_and_full_refund(): void
    {
        $order = $this->createAwaitingPaymentOrder();
        $gateway = app(PaymentGatewayInterface::class);

        $created = $gateway->createPayment($order, ['card_number' => FakePaymentGateway::CARD_SUCCESS]);
        /** @var Payment $payment */
        $payment = $created['payment'];

        $response = $this->postJson('/api/payments/callback', [
            'transaction_id' => $payment->transaction_id,
            'status' => 'paid',
        ]);

        $response->assertStatus(200)->assertJson(['success' => true, 'status' => Payment::STATUS_PAID]);
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);

        // Частичный возврат
        $partial = $gateway->refund($payment->fresh(), 40000.00, 'Частичная компенсация');
        $this->assertTrue($partial['success']);
        $this->assertSame(Payment::STATUS_PARTIALLY_REFUNDED, $payment->fresh()->status);
        $this->assertEquals(40000.00, (float) $payment->fresh()->refund_amount);

        // Полный возврат остатка
        $full = $gateway->refund($payment->fresh(), null, 'Полный возврат остатка');
        $this->assertTrue($full['success']);
        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
        $this->assertEquals(100000.00, (float) $payment->fresh()->refund_amount);
    }
}

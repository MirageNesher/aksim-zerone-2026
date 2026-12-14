<?php

namespace Tests\Feature\Storefront;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\City;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function seedProductWithStock(int $stock = 5, float $price = 50000): array
    {
        $city = City::firstOrCreate(
            ['slug' => 'almaty'],
            ['name' => 'Алматы', 'delivery_base_price' => 3000, 'is_active' => true]
        );

        $warehouse = Warehouse::firstOrCreate(
            ['code' => 'WH-MAIN'],
            ['name' => 'Основной', 'city_id' => $city->id, 'is_active' => true, 'is_default' => true]
        );

        $category = Category::firstOrCreate(
            ['slug' => 'divany'],
            ['name' => 'Диваны', 'is_active' => true]
        );

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Диван Комфорт',
            'slug' => 'divan-komfort-' . uniqid(),
            'sku' => 'SKU-' . uniqid(),
            'price' => $price,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Бежевый',
            'sku' => $product->sku . '-V1',
            'price' => $price,
            'is_default' => true,
            'is_active' => true,
        ]);

        if ($stock > 0) {
            app(StockService::class)->incoming($warehouse->id, $product->id, $variant->id, $stock);
        }

        return compact('city', 'warehouse', 'category', 'product', 'variant');
    }

    public function test_guest_can_add_update_and_remove_cart_item(): void
    {
        $data = $this->seedProductWithStock(5);

        $session = ['_cart_session_id' => 'guest-1'];

        $this->withSession($session)->post(route('cart.add'), [
            'product_id' => $data['product']->id,
            'product_variant_id' => $data['variant']->id,
            'quantity' => 2,
        ])->assertRedirect();

        $item = CartItem::firstOrFail();
        $this->assertSame(2, $item->quantity);

        $this->withSession($session)->patch(route('cart.update', $item), ['quantity' => 4])->assertRedirect();
        $this->assertSame(4, $item->fresh()->quantity);

        $this->withSession($session)->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('Диван Комфорт');

        $this->withSession($session)->delete(route('cart.remove', $item))->assertRedirect();
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_adding_more_than_available_stock_returns_error(): void
    {
        $data = $this->seedProductWithStock(2);

        $response = $this->post(route('cart.add'), [
            'product_id' => $data['product']->id,
            'product_variant_id' => $data['variant']->id,
            'quantity' => 3,
        ]);

        $response->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_updating_cart_item_beyond_available_stock_returns_error(): void
    {
        $data = $this->seedProductWithStock(2);

        $session = ['_cart_session_id' => 'guest-2'];

        $this->withSession($session)->post(route('cart.add'), [
            'product_id' => $data['product']->id,
            'product_variant_id' => $data['variant']->id,
            'quantity' => 1,
        ]);

        $item = CartItem::firstOrFail();

        $response = $this->withSession($session)->patch(route('cart.update', $item), ['quantity' => 5]);
        $response->assertSessionHasErrors('cart');
        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_promo_code_applies_percent_discount_and_validates_min_amount(): void
    {
        $data = $this->seedProductWithStock(5, 50000);

        PromoCode::create([
            'code' => 'SALE10',
            'type' => PromoCode::TYPE_PERCENT,
            'value' => 10,
            'min_order_amount' => 40000,
            'is_active' => true,
        ]);

        PromoCode::create([
            'code' => 'BIGONLY',
            'type' => PromoCode::TYPE_FIXED,
            'value' => 5000,
            'min_order_amount' => 200000,
            'is_active' => true,
        ]);

        $session = ['_cart_session_id' => 'guest-3'];

        $this->withSession($session)->post(route('cart.add'), [
            'product_id' => $data['product']->id,
            'product_variant_id' => $data['variant']->id,
            'quantity' => 1,
        ]);

        $this->withSession($session)->post(route('cart.promo'), ['code' => 'BIGONLY'])
            ->assertSessionHasErrors('promo');

        $this->withSession($session)->post(route('cart.promo'), ['code' => 'SALE10'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->withSession($session)->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('45 000');
    }

    public function test_guest_cart_merges_into_user_cart_on_login(): void
    {
        $data = $this->seedProductWithStock(10);
        $user = User::factory()->create(['password' => 'secret123']);

        // Existing user cart with quantity 1
        $userCart = Cart::create(['user_id' => $user->id]);
        $userCart->items()->create([
            'product_id' => $data['product']->id,
            'product_variant_id' => $data['variant']->id,
            'quantity' => 1,
            'selected_services' => [],
        ]);

        $session = ['_cart_session_id' => 'guest-4'];

        // Guest adds quantity 2
        $this->withSession($session)->post(route('cart.add'), [
            'product_id' => $data['product']->id,
            'product_variant_id' => $data['variant']->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->withSession($session)->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secret123',
        ])->assertRedirect(route('profile.index'));

        $this->assertSame(3, $userCart->fresh()->items()->first()->quantity);
        $this->assertSame(1, Cart::where('user_id', $user->id)->count());
    }

    public function test_end_to_end_checkout_online_and_fakepay_3ds_payment(): void
    {
        $data = $this->seedProductWithStock(5, 80000);

        $session = ['_cart_session_id' => 'guest-5'];

        $this->withSession($session)->post(route('cart.add'), [
            'product_id' => $data['product']->id,
            'product_variant_id' => $data['variant']->id,
            'quantity' => 1,
        ]);

        $this->withSession($session)->get(route('checkout.index'))->assertStatus(200);

        $checkoutResponse = $this->withSession($session)->post(route('checkout.store'), [
            'customer_name' => 'Мария Смирнова',
            'customer_phone' => '+7 701 555 44 33',
            'customer_email' => 'maria@example.test',
            'delivery_method' => 'courier',
            'city_id' => $data['city']->id,
            'street' => 'Абая',
            'building' => '10',
            'payment_method' => 'online',
        ]);

        $payment = Payment::firstOrFail();
        $order = $payment->order;
        $checkoutResponse->assertRedirect(route('fakepay.show', $payment));
        $this->assertSame(Order::STATUS_AWAITING_PAYMENT, $order->status);

        // Card 4242... triggers 3DS
        $this->post(route('fakepay.process', $payment), [
            'card_number' => '4242 4242 4242 4242',
            'expiry' => '12/28',
            'cvv' => '123',
        ])->assertRedirect();

        $payment3ds = Payment::latest('id')->first();
        $this->assertSame(Payment::STATUS_REQUIRES_3DS, $payment3ds->status);

        // Verify 3DS with code 1234
        $this->post(route('fakepay.process', $payment3ds), [
            'code' => '1234',
        ])->assertRedirect(route('checkout.success', $order));

        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertSame(Payment::STATUS_PAID, $payment3ds->fresh()->status);
        $this->get(route('checkout.success', $order))->assertStatus(200);
    }

    public function test_checkout_cash_order_reserves_stock_and_clears_cart(): void
    {
        $data = $this->seedProductWithStock(5, 60000);

        $session = ['_cart_session_id' => 'guest-6'];

        $this->withSession($session)->post(route('cart.add'), [
            'product_id' => $data['product']->id,
            'product_variant_id' => $data['variant']->id,
            'quantity' => 2,
        ]);

        $response = $this->withSession($session)->post(route('checkout.store'), [
            'customer_name' => 'Иван Петров',
            'customer_phone' => '+7 702 123 45 67',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash_on_delivery',
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('checkout.success', $order));
        $this->assertSame(Order::STATUS_NEW, $order->status);
        $this->assertDatabaseCount('cart_items', 0);

        $available = app(StockService::class)->getTotalAvailableQuantity(
            $data['product']->id,
            $data['variant']->id
        );
        $this->assertSame(3, $available);
    }
}

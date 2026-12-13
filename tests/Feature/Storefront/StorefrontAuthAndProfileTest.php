<?php

namespace Tests\Feature\Storefront;

use App\Models\Address;
use App\Models\Category;
use App\Models\City;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use App\Services\Order\OrderWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontAuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_logout(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Новый Покупатель',
            'email' => 'newuser@example.test',
            'phone' => '+7 701 000 11 22',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('profile.index'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'newuser@example.test',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_login_brute_force_locks_account_after_5_failed_attempts_for_15_minutes(): void
    {
        $user = User::factory()->create([
            'email' => 'victim@example.test',
            'password' => 'correct-password',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('login.store'), [
                'email' => 'victim@example.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $user->refresh();
        $this->assertSame(5, $user->failed_login_attempts);
        $this->assertNotNull($user->locked_until);
        $this->assertTrue($user->locked_until->isFuture());

        // Even with the correct password, login must be blocked while locked
        $this->post(route('login.store'), [
            'email' => 'victim@example.test',
            'password' => 'correct-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guest_can_track_order_by_number_and_phone_and_fails_with_wrong_phone(): void
    {
        $order = Order::create([
            'order_number' => 'MS-TRACK-100',
            'status' => Order::STATUS_ASSEMBLING,
            'payment_method' => 'cash',
            'payment_status' => 'pending',
            'delivery_method' => 'courier',
            'delivery_status' => 'pending',
            'customer_name' => 'Гость',
            'customer_phone' => '+7 (701) 999-88-77',
            'customer_email' => 'guest@example.test',
            'subtotal' => 50000,
            'discount_amount' => 0,
            'delivery_cost' => 0,
            'services_cost' => 0,
            'total' => 50000,
        ]);

        $this->get(route('orders.track', [
            'order_number' => 'MS-TRACK-100',
            'phone' => '87019998877',
        ]))->assertStatus(200)->assertSee('MS-TRACK-100')->assertSee('assembling');

        $this->get(route('orders.track', [
            'order_number' => 'MS-TRACK-100',
            'phone' => '7001112233',
        ]))->assertStatus(200)->assertSee('Контактные данные не совпадают');
    }

    public function test_authenticated_user_can_view_profile_manage_addresses_and_favorites(): void
    {
        $user = User::factory()->create();
        $city = City::create(['name' => 'Астана', 'slug' => 'astana', 'is_active' => true]);
        $category = Category::create(['name' => 'Стулья', 'slug' => 'stulya', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Стул Сканди',
            'slug' => 'stul-skandi',
            'sku' => 'CHR-100',
            'price' => 15000,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $this->actingAs($user)->get(route('profile.index'))->assertStatus(200);

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Обновлённое Имя',
            'phone' => '+7 705 111 22 33',
        ])->assertRedirect();
        $this->assertSame('Обновлённое Имя', $user->fresh()->name);

        $this->actingAs($user)->post(route('profile.addresses.store'), [
            'city_id' => $city->id,
            'street' => 'Туран',
            'building' => '24',
            'is_default' => 1,
        ])->assertRedirect();

        $address = Address::firstOrFail();
        $this->actingAs($user)->delete(route('profile.addresses.destroy', $address))->assertRedirect();
        $this->assertDatabaseCount('addresses', 0);

        $this->actingAs($user)->post(route('favorites.toggle', $product))->assertRedirect();
        $this->assertDatabaseHas('favorites', ['user_id' => $user->id, 'product_id' => $product->id]);
        $this->actingAs($user)->get(route('favorites.index'))->assertStatus(200)->assertSee('Стул Сканди');
    }

    public function test_user_can_cancel_order_and_repeat_order(): void
    {
        $user = User::factory()->create();
        $city = City::create(['name' => 'Алматы', 'slug' => 'almaty', 'is_active' => true]);
        $warehouse = Warehouse::create([
            'name' => 'Основной',
            'code' => 'WH-1',
            'city_id' => $city->id,
            'is_active' => true,
            'is_default' => true,
        ]);
        $category = Category::create(['name' => 'Столы', 'slug' => 'stoly', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Стол Обеденный',
            'slug' => 'stol-obedenny',
            'sku' => 'TBL-50',
            'price' => 45000,
            'status' => Product::STATUS_ACTIVE,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Дуб',
            'sku' => 'TBL-50-V1',
            'price' => 45000,
            'is_active' => true,
        ]);

        app(StockService::class)->incoming($warehouse->id, $product->id, $variant->id, 5);

        $order = app(OrderWorkflowService::class)->createOrder([
            'user_id' => $user->id,
            'payment_method' => 'cash',
            'delivery_method' => 'courier',
            'customer_name' => $user->name,
            'customer_phone' => '+77010000000',
            'subtotal' => 45000,
            'discount_amount' => 0,
            'delivery_cost' => 0,
            'services_cost' => 0,
            'total' => 45000,
        ], [[
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'sku' => $variant->sku,
            'price' => 45000,
            'quantity' => 1,
            'services_total' => 0,
            'total' => 45000,
        ]], $user);

        $this->actingAs($user)->post(route('orders.cancel', $order))->assertRedirect();
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);

        $this->actingAs($user)->post(route('orders.repeat', $order))
            ->assertRedirect(route('cart.index'));
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
    }
}

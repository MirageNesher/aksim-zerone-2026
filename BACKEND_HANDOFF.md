# Backend Handoff — MebelShop Storefront

Документ для фронтенд-разработчика: контракт маршрутов (`routes/web.php`), передаваемые в Blade-шаблоны переменные, доступные аксессоры моделей и инструкция по локальному запуску.

---

## 1. Запуск проекта

```bash
# Поднять контейнеры (app, nginx, mysql, scheduler)
docker compose up -d

# Миграции и сидеры (при необходимости)
docker compose exec app php artisan migrate --seed

# Сборка фронтенда (Vite + Tailwind)
npm install
npm run dev
# или для production:
npm run build

# Запуск тестов
docker compose exec -T app php artisan test
```

- Сайт доступен на `http://localhost:8080`
- Админ-панель Filament: `http://localhost:8080/admin`

---

## 2. Контракт маршрутов (`routes/web.php`)

### Публичная витрина и каталог

| Method | URI | Name | Controller | Middleware |
|---|---|---|---|---|
| GET | `/` | `home` | `HomeController@index` | `web` |
| GET | `/catalog/{categorySlug?}` | `catalog.index` | `CatalogController@index` | `web` |
| GET | `/product/{slug}` | `product.show` | `CatalogController@show` | `web` |
| GET | `/search/suggest` | `search.suggest` | `CatalogController@searchSuggest` | `web` |
| GET | `/delivery/calculate` | `delivery.calculate` | `CatalogController@calculateDelivery` | `web` |
| POST | `/product/{product}/reviews` | `reviews.store` | `CatalogController@storeReview` | `web` |
| POST | `/product/{product}/stock-subscribe` | `stock.subscribe` | `CatalogController@subscribeStock` | `web` |
| GET | `/orders/track` | `orders.track` | `OrderTrackingController@track` | `web` |
| GET | `/pages/{slug}` | `pages.show` | `PageController@show` | `web` |

### Корзина

| Method | URI | Name | Controller | Middleware |
|---|---|---|---|---|
| GET | `/cart` | `cart.index` | `CartController@index` | `web` |
| POST | `/cart/add` | `cart.add` | `CartController@add` | `web` |
| PATCH | `/cart/items/{item}` | `cart.update` | `CartController@update` | `web` |
| DELETE | `/cart/items/{item}` | `cart.remove` | `CartController@remove` | `web` |
| POST | `/cart/promo` | `cart.promo` | `CartController@promo` | `web` |

### Оформление заказа и FakePay

| Method | URI | Name | Controller | Middleware |
|---|---|---|---|---|
| GET | `/checkout` | `checkout.index` | `CheckoutController@index` | `web` |
| POST | `/checkout` | `checkout.store` | `CheckoutController@store` | `web` |
| GET | `/checkout/success/{order}` | `checkout.success` | `CheckoutController@success` | `web` |
| GET | `/fakepay/{payment}` | `fakepay.show` | `CheckoutController@showFakePay` | `web` |
| POST | `/fakepay/{payment}` | `fakepay.process` | `CheckoutController@processFakePay` | `web` |

### Аутентификация

| Method | URI | Name | Controller | Middleware |
|---|---|---|---|---|
| GET | `/login` | `login` | `AuthController@showLogin` | `web, guest` |
| POST | `/login` | `login.store` | `AuthController@login` | `web, guest` |
| GET | `/register` | `register` | `AuthController@showRegister` | `web, guest` |
| POST | `/register` | `register.store` | `AuthController@register` | `web, guest` |
| GET | `/forgot-password` | `password.request` | `AuthController@showForgotPassword` | `web, guest` |
| POST | `/forgot-password` | `password.email` | `AuthController@sendResetLink` | `web, guest` |
| POST | `/logout` | `logout` | `AuthController@logout` | `web, auth` |

> **Защита от брутфорса:** после 5 неудачных попыток входа аккаунт блокируется на 15 минут (`users.failed_login_attempts`, `users.locked_until` + `RateLimiter`). При успешном входе/регистрации гостевая корзина автоматически объединяется с корзиной пользователя.

### Личный кабинет и избранное (`auth`)

| Method | URI | Name | Controller | Middleware |
|---|---|---|---|---|
| GET | `/profile` | `profile.index` | `ProfileController@index` | `web, auth` |
| PATCH | `/profile` | `profile.update` | `ProfileController@update` | `web, auth` |
| GET | `/profile/orders` | `profile.orders` | `ProfileController@orders` | `web, auth` |
| GET | `/profile/orders/{order}` | `profile.orders.show` | `ProfileController@showOrder` | `web, auth` |
| POST | `/profile/addresses` | `profile.addresses.store` | `ProfileController@storeAddress` | `web, auth` |
| DELETE | `/profile/addresses/{address}` | `profile.addresses.destroy` | `ProfileController@destroyAddress` | `web, auth` |
| POST | `/orders/{order}/cancel` | `orders.cancel` | `ProfileController@cancelOrder` | `web, auth` |
| POST | `/orders/{order}/pay` | `orders.pay` | `ProfileController@payOrder` | `web, auth` |
| POST | `/orders/{order}/repeat` | `orders.repeat` | `ProfileController@repeatOrder` | `web, auth` |
| GET | `/favorites` | `favorites.index` | `FavoriteController@index` | `web, auth` |
| POST | `/favorites/{product}` | `favorites.toggle` | `FavoriteController@toggle` | `web, auth` |

---

## 3. Переменные, передаваемые в Blade-шаблоны

- **`home` (`resources/views/home.blade.php`)**:
  - `$banners`: активные hero-баннеры (`Banner[]`)
  - `$categories`: корневые активные категории с `children` (`Category[]`)
  - `$hits`: до 8 активных хитов (`Product[]`)
  - `$newProducts`: до 8 активных новинок (`Product[]`)
  - `$rooms`: активные комнаты с `products_count` (`Room[]`)

- **`catalog.index` (`resources/views/catalog/index.blade.php`)**:
  - `$category`: текущая категория или `null`
  - `$products`: `LengthAwarePaginator<Product>`
  - `$categories`, `$colors`, `$materials`, `$manufacturers`, `$rooms`, `$collections`
  - `$filters`: массив активных query-параметров (`q`, `price_min`, `price_max`, `color`, `material`, `manufacturer`, `room`, `collection`, `in_stock`, `discount`, `sort`)
  - `$sort`: текущая сортировка (`popular`, `price_asc`, `price_desc`, `newest`, `discount`, `rating`)

- **`catalog.show` (`resources/views/catalog/show.blade.php`)**:
  - `$product`: `Product` (с загруженными `category.parent`, `manufacturer`, `collection`, `variants.color`, `variants.material`, `variants.stocks.warehouse`, `images`, `attributeValues.attribute`, `services`, `rooms`, `reviews`)
  - `$similarProducts`: до 4 похожих товаров
  - `$cities`: активные города для калькулятора доставки
  - `$isFavorite`: `bool`

- **`cart.index` (`resources/views/cart/index.blade.php`)**:
  - `$cart`: модель `Cart`
  - `$items`: массив позиций (`model`, `product`, `variant`, `unit_price`, `quantity`, `available_stock`, `services`, `services_total`, `line_total`)
  - `$items_count`, `$subtotal`, `$services_cost`, `$discount_amount`, `$total`
  - `$promo_code`: `PromoCode|null`
  - `$free_delivery_threshold`, `$remaining_for_free_delivery`

- **`checkout.index` (`resources/views/checkout/index.blade.php`)**:
  - Все переменные сводки корзины (как в `cart.index`) + `$cities` (с `districts`), `$user`, `$addresses`

- **`checkout.success` (`resources/views/checkout/success.blade.php`)**:
  - `$order`: `Order` (с `items`, `latestShipment`, `latestPayment`)

- **`checkout.fakepay` (`resources/views/checkout/fakepay.blade.php`)**:
  - `$payment`: `Payment` (с `order.items`)
  - `$attemptsLeft`: `int` (остаток попыток 3DS)

- **`orders.track` (`resources/views/orders/track.blade.php`)**:
  - `$order`: `Order|null`, `$searched`: `bool`, `$error`: `string|null`, `$orderNumber`, `$phone`, `$email`

- **`pages.show` (`resources/views/pages/show.blade.php`)**:
  - `$page`: `Page`

- **`profile.index` (`resources/views/profile/index.blade.php`)**:
  - `$user`, `$orders` (последние 5), `$addresses`, `$cities`

- **`profile.orders` (`resources/views/profile/orders.blade.php`)**:
  - `$orders`: `LengthAwarePaginator<Order>`

- **`profile.order-show` (`resources/views/profile/order-show.blade.php`)**:
  - `$order`: `Order` (с `items.product.images`, `items.variant`, `statusHistory`, `payments`, `shipments.events`)

- **`favorites.index` (`resources/views/favorites/index.blade.php`)**:
  - `$favorites`: коллекция `Favorite` с загруженным `product`

---

## 4. Полезные аксессоры моделей и тестовые данные FakePay

- `Product`: `main_image`, `rating_avg`, `reviews_count`, `services`, `attributeValues`
- `ProductVariant`: `available_stock`, `color`, `material`
- `Order`: `can_be_cancelled`, `can_be_paid`, `items`, `shipment`
- `Review`: `is_verified_purchase`

**Тестовые карты FakePay:**
- `4242 4242 4242 4242` — требует 3DS (код подтверждения: `1234`, максимум 3 попытки)
- См. `App\Services\Payment\FakePaymentGateway` для остальных тестовых карт (успех без 3DS, отказ банка, недостаточно средств).

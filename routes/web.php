<?php

use App\Http\Controllers\Admin\OrderInvoiceController;
use App\Http\Controllers\Storefront\AuthController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\FavoriteController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\OrderTrackingController;
use App\Http\Controllers\Storefront\PageController;
use App\Http\Controllers\Storefront\ProfileController;
use Illuminate\Support\Facades\Route;

// Public storefront
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/catalog/{categorySlug?}', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/product/{slug}', [CatalogController::class, 'show'])->name('product.show');
Route::get('/search/suggest', [CatalogController::class, 'searchSuggest'])->name('search.suggest');
Route::get('/delivery/calculate', [CatalogController::class, 'calculateDelivery'])->name('delivery.calculate');
Route::post('/product/{product}/reviews', [CatalogController::class, 'storeReview'])->name('reviews.store');
Route::post('/product/{product}/stock-subscribe', [CatalogController::class, 'subscribeStock'])->name('stock.subscribe');

// Cart
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/items/{item}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/promo', [CartController::class, 'promo'])->name('cart.promo');

// Checkout & FakePay
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::get('/fakepay/{payment}', [CheckoutController::class, 'showFakePay'])->name('fakepay.show');
Route::post('/fakepay/{payment}', [CheckoutController::class, 'processFakePay'])->name('fakepay.process');

// Guest order tracking & CMS pages
Route::get('/orders/track', [OrderTrackingController::class, 'track'])->name('orders.track');
Route::get('/pages/{slug}', [PageController::class, 'show'])->name('pages.show');

// Auth (guest)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
});

// Authenticated customer area
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/orders', [ProfileController::class, 'orders'])->name('profile.orders');
    Route::get('/profile/orders/{order}', [ProfileController::class, 'showOrder'])->name('profile.orders.show');
    Route::post('/profile/addresses', [ProfileController::class, 'storeAddress'])->name('profile.addresses.store');
    Route::delete('/profile/addresses/{address}', [ProfileController::class, 'destroyAddress'])->name('profile.addresses.destroy');

    Route::post('/orders/{order}/cancel', [ProfileController::class, 'cancelOrder'])->name('orders.cancel');
    Route::post('/orders/{order}/pay', [ProfileController::class, 'payOrder'])->name('orders.pay');
    Route::post('/orders/{order}/repeat', [ProfileController::class, 'repeatOrder'])->name('orders.repeat');

    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorites/{product}', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
});

// Admin invoice
Route::get('/admin/orders/{order}/invoice', [OrderInvoiceController::class, 'show'])
    ->middleware(['web', 'auth'])
    ->name('admin.orders.invoice');

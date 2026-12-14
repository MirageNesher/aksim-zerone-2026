<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\AddToCartRequest;
use App\Http\Requests\Storefront\ApplyPromoRequest;
use App\Http\Requests\Storefront\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Cart\CartService;
use App\Services\Exceptions\InsufficientStockException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {
    }

    public function index(): View
    {
        $cart = $this->cartService->getOrCreateCart();
        $summary = $this->cartService->summary($cart);

        return view('cart.index', $summary);
    }

    public function add(AddToCartRequest $request): RedirectResponse
    {
        $cart = $this->cartService->getOrCreateCart();
        $product = Product::where('status', Product::STATUS_ACTIVE)->findOrFail($request->integer('product_id'));

        $variant = null;
        if ($request->filled('product_variant_id')) {
            $variant = ProductVariant::where('product_id', $product->id)
                ->where('is_active', true)
                ->findOrFail($request->integer('product_variant_id'));
        } else {
            $variant = $product->variants()->where('is_active', true)->orderByDesc('is_default')->first();
        }

        try {
            $this->cartService->addItem(
                $cart,
                $product,
                $variant,
                $request->integer('quantity'),
                $request->input('service_ids', [])
            );
        } catch (InsufficientStockException|InvalidArgumentException $e) {
            return back()->withErrors(['cart' => $e->getMessage()]);
        }

        return back()->with('status', 'Товар добавлен в корзину.');
    }

    public function update(UpdateCartItemRequest $request, CartItem $item): RedirectResponse
    {
        $cart = $this->cartService->getOrCreateCart();
        abort_unless($item->cart_id === $cart->id, 403);

        try {
            $this->cartService->updateQuantity($item, $request->integer('quantity'));
        } catch (InsufficientStockException|InvalidArgumentException $e) {
            return back()->withErrors(['cart' => $e->getMessage()]);
        }

        return back()->with('status', 'Количество обновлено.');
    }

    public function remove(CartItem $item): RedirectResponse
    {
        $cart = $this->cartService->getOrCreateCart();
        abort_unless($item->cart_id === $cart->id, 403);

        $item->delete();

        return back()->with('status', 'Товар удалён из корзины.');
    }

    public function promo(ApplyPromoRequest $request): RedirectResponse
    {
        $cart = $this->cartService->getOrCreateCart();

        try {
            $promo = $this->cartService->applyPromoCode($cart, $request->input('code'));
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['promo' => $e->getMessage()]);
        }

        return back()->with('status', $promo
            ? "Промокод {$promo->code} применён."
            : 'Промокод отменён.');
    }
}

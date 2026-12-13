<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreAddressRequest;
use App\Http\Requests\Storefront\UpdateProfileRequest;
use App\Models\Address;
use App\Models\City;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Cart\CartService;
use App\Services\Exceptions\InsufficientStockException;
use App\Services\Exceptions\InvalidOrderTransitionException;
use App\Services\Order\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class ProfileController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $orders = $user->orders()
            ->with(['items', 'latestShipment'])
            ->latest()
            ->limit(5)
            ->get();

        $addresses = $user->addresses()
            ->with(['city', 'district'])
            ->orderByDesc('is_default')
            ->get();

        $cities = City::where('is_active', true)
            ->with(['districts' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        return view('profile.index', compact('user', 'orders', 'addresses', 'cities'));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        Auth::user()->update($request->validated());

        return back()->with('status', 'Профиль обновлён.');
    }

    public function orders(): View
    {
        $orders = Auth::user()->orders()
            ->with(['items', 'latestShipment', 'latestPayment'])
            ->latest()
            ->paginate(10);

        return view('profile.orders', compact('orders'));
    }

    public function showOrder(Order $order): View
    {
        abort_unless($order->user_id === Auth::id(), 403);

        $order->load([
            'items.product.images',
            'items.variant',
            'statusHistory',
            'payments',
            'shipments.events',
        ]);

        return view('profile.order-show', compact('order'));
    }

    public function storeAddress(StoreAddressRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $data = $request->validated();

        if ($request->boolean('is_default')) {
            $user->addresses()->update(['is_default' => false]);
        }

        $user->addresses()->create(array_merge($data, [
            'has_elevator' => $request->boolean('has_elevator'),
            'is_default' => $request->boolean('is_default'),
        ]));

        return back()->with('status', 'Адрес добавлен.');
    }

    public function destroyAddress(Address $address): RedirectResponse
    {
        abort_unless($address->user_id === Auth::id(), 403);
        $address->delete();

        return back()->with('status', 'Адрес удалён.');
    }

    public function cancelOrder(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        abort_unless($order->user_id === Auth::id(), 403);

        if (! $order->can_be_cancelled) {
            return back()->withErrors(['order' => 'Этот заказ уже нельзя отменить.']);
        }

        try {
            $workflow->transition(
                $order,
                Order::STATUS_CANCELLED,
                Auth::user(),
                (string) $request->input('reason', 'Отменён покупателем')
            );
        } catch (InvalidOrderTransitionException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        }

        return back()->with('status', "Заказ {$order->order_number} отменён.");
    }

    public function payOrder(Order $order): RedirectResponse
    {
        abort_unless($order->user_id === Auth::id(), 403);

        if (! $order->can_be_paid) {
            return back()->withErrors(['order' => 'Этот заказ не ожидает оплаты.']);
        }

        $payment = $order->payments()
            ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_REQUIRES_3DS])
            ->latest()
            ->first();

        if (! $payment) {
            $payment = Payment::create([
                'order_id' => $order->id,
                'driver' => 'fake',
                'method' => 'card',
                'status' => Payment::STATUS_PENDING,
                'amount' => $order->total,
            ]);
        }

        return redirect()->route('fakepay.show', $payment);
    }

    public function repeatOrder(Order $order, CartService $cartService): RedirectResponse
    {
        abort_unless($order->user_id === Auth::id(), 403);

        $order->load(['items.product', 'items.variant']);
        $cart = $cartService->getOrCreateCart();

        $addedCount = 0;
        $skipped = [];

        foreach ($order->items as $item) {
            if (! $item->product) {
                $skipped[] = $item->product_name;
                continue;
            }

            $serviceIds = collect($item->services_snapshot ?? [])
                ->pluck('id')
                ->filter()
                ->values()
                ->all();

            try {
                $cartService->addItem($cart, $item->product, $item->variant, $item->quantity, $serviceIds);
                $addedCount++;
            } catch (InsufficientStockException|InvalidArgumentException) {
                $skipped[] = $item->product_name;
            }
        }

        $redirect = redirect()->route('cart.index');

        if ($addedCount === 0) {
            return $redirect->withErrors(['cart' => 'Товары из этого заказа сейчас недоступны.']);
        }

        if (! empty($skipped)) {
            return $redirect->with('status', 'Часть товаров добавлена в корзину. Недостаточно на складе: ' . implode(', ', $skipped));
        }

        return $redirect->with('status', 'Товары из заказа добавлены в корзину.');
    }
}

<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CheckoutRequest;
use App\Http\Requests\Storefront\FakePayProcessRequest;
use App\Models\City;
use App\Models\District;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Services\Cart\CartService;
use App\Services\Delivery\DeliveryProviderInterface;
use App\Services\Exceptions\InsufficientStockException;
use App\Services\Inventory\StockService;
use App\Services\Order\OrderWorkflowService;
use App\Services\Payment\FakePaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly StockService $stockService,
        private readonly DeliveryProviderInterface $deliveryProvider,
        private readonly OrderWorkflowService $orderWorkflowService,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        $cart = $this->cartService->getOrCreateCart();
        $summary = $this->cartService->summary($cart);

        if (empty($summary['items'])) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Корзина пуста.']);
        }

        $cities = City::where('is_active', true)
            ->with(['districts' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $user = Auth::user();
        $addresses = $user ? $user->addresses()->with(['city', 'district'])->get() : collect();

        return view('checkout.index', array_merge($summary, compact('cities', 'user', 'addresses')));
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $cart = $this->cartService->getOrCreateCart();
        $summary = $this->cartService->summary($cart);

        if (empty($summary['items'])) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Корзина пуста.']);
        }

        $city = $request->filled('city_id') ? City::find($request->integer('city_id')) : null;
        $district = $request->filled('district_id') ? District::find($request->integer('district_id')) : null;
        $deliveryMethod = (string) $request->input('delivery_method');
        $paymentMethod = (string) $request->input('payment_method');

        $deliveryItems = array_map(fn (array $row): array => [
            'product_id' => $row['product']->id,
            'price' => $row['unit_price'],
            'quantity' => $row['quantity'],
        ], $summary['items']);

        $deliveryCalc = $this->deliveryProvider->calculate([
            'city_id' => $city?->id,
            'district_id' => $district?->id,
            'delivery_method' => $deliveryMethod,
            'subtotal' => $summary['subtotal'],
        ], $deliveryItems);

        $deliveryCost = (float) ($deliveryCalc['cost'] ?? 0);

        try {
            $result = DB::transaction(function () use ($request, $cart, $summary, $city, $district, $deliveryMethod, $paymentMethod, $deliveryCost): array {
                $orderItems = [];
                foreach ($summary['items'] as $row) {
                    $product = $row['product'];
                    $variant = $row['variant'];
                    $available = $this->stockService->getTotalAvailableQuantity($product->id, $variant?->id);
                    if ($available < $row['quantity']) {
                        throw new InsufficientStockException(
                            "Товар «{$product->name}» доступен только в количестве {$available} шт."
                        );
                    }

                    $orderItems[] = [
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'product_name' => $product->name,
                        'variant_name' => $variant?->name,
                        'sku' => $variant?->sku ?? $product->sku,
                        'price' => $row['unit_price'],
                        'quantity' => $row['quantity'],
                        'services_snapshot' => $row['services'],
                        'services_total' => $row['services_total'],
                        'total' => $row['line_total'],
                    ];
                }

                /** @var ?PromoCode $promo */
                $promo = $summary['promo_code'];
                if ($promo) {
                    $promo->increment('used_count');
                }

                $total = max(0.0, round(
                    $summary['subtotal'] - $summary['discount_amount'] + $summary['services_cost'] + $deliveryCost,
                    2
                ));

                $order = $this->orderWorkflowService->createOrder([
                    'user_id' => Auth::id(),
                    'promo_code_id' => $promo?->id,
                    'promo_code_snapshot' => $promo?->code,
                    'payment_method' => $paymentMethod,
                    'delivery_method' => $deliveryMethod,
                    'customer_name' => $request->input('customer_name'),
                    'customer_phone' => $request->input('customer_phone'),
                    'customer_email' => $request->input('customer_email'),
                    'city_id' => $city?->id,
                    'district_id' => $district?->id,
                    'city_name' => $city?->name,
                    'district_name' => $district?->name,
                    'street' => $request->input('street'),
                    'building' => $request->input('building'),
                    'apartment' => $request->input('apartment'),
                    'floor' => $request->input('floor'),
                    'has_elevator' => $request->boolean('has_elevator'),
                    'delivery_comment' => $request->input('delivery_comment'),
                    'subtotal' => $summary['subtotal'],
                    'discount_amount' => $summary['discount_amount'],
                    'delivery_cost' => $deliveryCost,
                    'services_cost' => $summary['services_cost'],
                    'total' => $total,
                ], $orderItems, Auth::user());

                $payment = null;
                if ($paymentMethod === 'online') {
                    $payment = Payment::create([
                        'order_id' => $order->id,
                        'driver' => 'fake',
                        'method' => 'card',
                        'status' => Payment::STATUS_PENDING,
                        'amount' => $order->total,
                    ]);
                }

                $this->cartService->clearCart($cart);

                return ['order' => $order, 'payment' => $payment];
            });
        } catch (InsufficientStockException $e) {
            return back()->withInput()->withErrors(['checkout' => $e->getMessage()]);
        }

        if ($result['payment']) {
            return redirect()->route('fakepay.show', $result['payment']);
        }

        return redirect()->route('checkout.success', $result['order']);
    }

    public function success(Order $order): View
    {
        $order->load(['items', 'latestShipment', 'latestPayment']);

        return view('checkout.success', compact('order'));
    }

    public function showFakePay(Payment $payment): View|RedirectResponse
    {
        $payment->load('order.items');
        if ($payment->status === Payment::STATUS_PAID && $payment->order) {
            return redirect()->route('checkout.success', $payment->order);
        }

        $maxAttempts = (int) config('mebelshop.fake_3ds_max_attempts', 3);
        $attemptsLeft = max(0, $maxAttempts - $payment->attempts);

        return view('checkout.fakepay', compact('payment', 'attemptsLeft'));
    }

    public function processFakePay(
        FakePayProcessRequest $request,
        Payment $payment,
        FakePaymentGateway $gateway
    ): RedirectResponse {
        $payment->load('order');
        $order = $payment->order;

        if (! $order) {
            return redirect()->route('home')->withErrors(['payment' => '????? ?? ??????.']);
        }

        if ($payment->status === Payment::STATUS_REQUIRES_3DS) {
            $res = $gateway->verify3ds($payment, (string) $request->input('code', ''));
            if ($res['success'] ?? false) {
                return redirect()->route('checkout.success', $order)
                    ->with('status', '?????? ??????? ????????????!');
            }

            return redirect()->route('fakepay.show', $payment->fresh())
                ->withErrors(['payment' => $res['message'] ?? '???????? 3DS-???.']);
        }

        $res = $gateway->createPayment($order, [
            'card_number' => (string) $request->input('card_number', ''),
            'expiry' => $request->input('expiry') ?? $request->input('card_expiry'),
            'cvv' => $request->input('cvv') ?? $request->input('card_cvv'),
        ]);

        /** @var ?Payment $newPayment */
        $newPayment = $res['payment'] ?? null;

        if ($newPayment && $payment->transaction_id === null && $newPayment->id !== $payment->id) {
            $payment->delete();
        }

        if (($res['success'] ?? false) && $newPayment) {
            if ($newPayment->status === Payment::STATUS_REQUIRES_3DS && $request->filled('code')) {
                $verifyRes = $gateway->verify3ds($newPayment, (string) $request->input('code', ''));
                if ($verifyRes['success'] ?? false) {
                    return redirect()->route('checkout.success', $order)
                        ->with('status', '?????? ??????? ????????????!');
                }

                return redirect()->route('fakepay.show', $newPayment->fresh())
                    ->withErrors(['payment' => $verifyRes['message'] ?? '???????? 3DS-???.']);
            }

            if ($newPayment->status === Payment::STATUS_PAID) {
                return redirect()->route('checkout.success', $order)
                    ->with('status', '?????? ?????? ???????!');
            }

            return redirect()->route('fakepay.show', $newPayment)
                ->with('status', $res['message'] ?? '??????? ??? ????????????? 3DS.');
        }

        return redirect()->route('fakepay.show', $newPayment ?? $payment)
            ->withErrors(['payment' => $res['message'] ?? '?????? ??????.']);
    }
}

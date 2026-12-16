<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StockSubscribeRequest;
use App\Http\Requests\Storefront\StoreReviewRequest;
use App\Models\Category;
use App\Models\City;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Room;
use App\Models\StockSubscription;
use App\Services\Delivery\DeliveryProviderInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request, ?string $categorySlug = null): View
    {
        $category = null;
        if ($categorySlug !== null) {
            $category = Category::where('slug', $categorySlug)
                ->where('is_active', true)
                ->with('children')
                ->firstOrFail();
        }

        $query = Product::query()
            ->where('status', Product::STATUS_ACTIVE)
            ->with(['category', 'images', 'variants.color', 'variants.material', 'variants.stocks.warehouse']);

        if ($category) {
            $categoryIds = collect([$category->id])
                ->merge($category->children->pluck('id'))
                ->all();
            $query->whereIn('category_id', $categoryIds);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $needle = '%' . mb_strtolower($search, 'UTF-8') . '%';
            $query->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(sku) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(short_description, "")) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(description, "")) LIKE ?', [$needle])
                    ->orWhereHas('variants', fn ($vq) => $vq->whereRaw('LOWER(sku) LIKE ?', [$needle]))
                    ->orWhereHas('category', fn ($cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$needle]));
            });
        }

        if ($request->filled('price_min')) {
            $query->where('price', '>=', (float) $request->query('price_min'));
        }

        if ($request->filled('price_max')) {
            $query->where('price', '<=', (float) $request->query('price_max'));
        }

        if ($color = $request->query('color')) {
            $query->whereHas('variants.color', function ($q) use ($color): void {
                is_numeric($color) ? $q->where('id', (int) $color) : $q->where('slug', $color);
            });
        }

        if ($material = $request->query('material')) {
            $query->whereHas('variants.material', function ($q) use ($material): void {
                is_numeric($material) ? $q->where('id', (int) $material) : $q->where('slug', $material);
            });
        }

        if ($manufacturer = $request->query('manufacturer')) {
            $query->whereHas('manufacturer', function ($q) use ($manufacturer): void {
                is_numeric($manufacturer) ? $q->where('id', (int) $manufacturer) : $q->where('slug', $manufacturer);
            });
        }

        if ($room = $request->query('room')) {
            $query->whereHas('rooms', function ($q) use ($room): void {
                is_numeric($room) ? $q->where('rooms.id', (int) $room) : $q->where('rooms.slug', $room);
            });
        }

        if ($collection = $request->query('collection')) {
            $query->whereHas('collection', function ($q) use ($collection): void {
                is_numeric($collection) ? $q->where('id', (int) $collection) : $q->where('slug', $collection);
            });
        }

        if ($request->boolean('in_stock')) {
            $query->whereHas('variants.stocks', function ($q): void {
                $q->whereRaw('quantity > reserved_quantity')
                    ->whereHas('warehouse', fn ($wq) => $wq->where('is_active', true));
            });
        }

        if ($request->boolean('discount')) {
            $query->whereNotNull('old_price')->whereColumn('old_price', '>', 'price');
        }

        $sort = (string) $request->query('sort', 'popular');
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'newest' => $query->orderByDesc('created_at'),
            'discount' => $query->orderByRaw('CASE WHEN old_price > price THEN (old_price - price) ELSE 0 END DESC'),
            'rating' => $query->orderByDesc('rating_avg'),
            default => $query->orderByDesc('sales_count')->orderByDesc('is_hit'),
        };

        $products = $query->paginate(12)->withQueryString();

        $categories = Category::where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $colors = Color::orderBy('sort_order')->get();
        $materials = Material::orderBy('sort_order')->get();
        $manufacturers = Manufacturer::where('is_active', true)->orderBy('name')->get();
        $rooms = Room::where('is_active', true)->orderBy('sort_order')->get();
        $collections = Collection::where('is_active', true)->orderBy('sort_order')->get();

        $filters = $request->only([
            'q', 'price_min', 'price_max', 'color', 'material',
            'manufacturer', 'room', 'collection', 'in_stock', 'discount', 'sort',
        ]);

        return view('catalog.index', compact(
            'category',
            'products',
            'categories',
            'colors',
            'materials',
            'manufacturers',
            'rooms',
            'collections',
            'filters',
            'sort',
        ));
    }

    public function show(string $slug): View
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('status', Product::STATUS_ACTIVE)
            ->with([
                'category.parent',
                'manufacturer',
                'collection',
                'variants' => fn ($q) => $q->where('is_active', true)->with(['color', 'material', 'stocks.warehouse']),
                'images',
                'attributeValues.attribute',
                'services' => fn ($q) => $q->where('is_active', true),
                'rooms',
                'reviews' => fn ($q) => $q->where('status', Review::STATUS_APPROVED)->latest(),
            ])
            ->firstOrFail();

        $product->increment('views_count');

        $similarProducts = Product::query()
            ->where('status', Product::STATUS_ACTIVE)
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with(['images', 'variants.stocks.warehouse'])
            ->limit(4)
            ->get();

        $cities = City::where('is_active', true)->orderBy('sort_order')->get();
        $isFavorite = Auth::check()
            ? Auth::user()->favorites()->where('product_id', $product->id)->exists()
            : false;

        return view('catalog.show', compact('product', 'similarProducts', 'cities', 'isFavorite'));
    }

    public function searchSuggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['items' => [], 'categories' => []]);
        }

        $needle = '%' . mb_strtolower($q, 'UTF-8') . '%';

        $categories = Category::query()
            ->where('is_active', true)
            ->whereRaw('LOWER(name) LIKE ?', [$needle])
            ->limit(3)
            ->get()
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'url' => route('catalog.index', $c->slug),
            ]);

        $items = Product::query()
            ->where('status', Product::STATUS_ACTIVE)
            ->where(function ($query) use ($needle): void {
                $query->whereRaw('LOWER(name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(sku) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(short_description, "")) LIKE ?', [$needle])
                    ->orWhereHas('variants', fn ($vq) => $vq->whereRaw('LOWER(sku) LIKE ?', [$needle]))
                    ->orWhereHas('category', fn ($cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$needle]));
            })
            ->with('images')
            ->limit(5)
            ->get()
            ->map(function (Product $p): array {
                $imgPath = (string) ($p->main_image?->path ?? '');
                $imgUrl = null;
                if ($imgPath !== '') {
                    if (str_starts_with($imgPath, 'http')) {
                        $imgUrl = $imgPath;
                    } elseif (file_exists(public_path(ltrim($imgPath, '/')))) {
                        $imgUrl = asset(ltrim($imgPath, '/'));
                    } else {
                        $imgUrl = asset('storage/' . ltrim($imgPath, '/'));
                    }
                }

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'slug' => $p->slug,
                    'sku' => $p->sku,
                    'price' => (float) $p->price,
                    'price_formatted' => number_format((float) $p->price, 0, '.', ' ') . ' ?',
                    'image' => $imgUrl,
                    'url' => route('product.show', $p->slug),
                ];
            });

        return response()->json([
            'items' => $items,
            'categories' => $categories,
        ]);
    }

    public function calculateDelivery(Request $request, DeliveryProviderInterface $deliveryProvider): JsonResponse
    {
        $cityId = $request->query('city_id');
        $districtId = $request->query('district_id');
        $productId = $request->query('product_id');
        $deliveryMethod = (string) $request->query('delivery_method', 'courier');

        $items = [];
        $subtotal = (float) $request->query('subtotal', 0);

        if ($productId && $product = Product::find($productId)) {
            $qty = max(1, (int) $request->query('quantity', 1));
            $items[] = [
                'product_id' => $product->id,
                'price' => (float) $product->price,
                'quantity' => $qty,
            ];
            if ($subtotal <= 0) {
                $subtotal = (float) $product->price * $qty;
            }
        }

        $result = $deliveryProvider->calculate([
            'city_id' => $cityId ? (int) $cityId : null,
            'district_id' => $districtId ? (int) $districtId : null,
            'delivery_method' => $deliveryMethod,
            'subtotal' => $subtotal,
        ], $items);

        return response()->json($result);
    }

    public function storeReview(StoreReviewRequest $request, Product $product): RedirectResponse
    {
        $user = Auth::user();
        $isVerifiedPurchase = false;
        $orderId = null;

        if ($user) {
            $matchingOrder = Order::query()
                ->where('user_id', $user->id)
                ->whereIn('status', [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED])
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                ->latest()
                ->first();

            if ($matchingOrder) {
                $isVerifiedPurchase = true;
                $orderId = $matchingOrder->id;
            }
        }

        Review::create([
            'product_id' => $product->id,
            'user_id' => $user?->id,
            'order_id' => $orderId,
            'author_name' => $user?->name ?? (string) $request->input('author_name'),
            'rating' => (int) $request->input('rating'),
            'pros' => $request->input('pros'),
            'cons' => $request->input('cons'),
            'comment' => (string) $request->input('comment'),
            'is_verified_purchase' => $isVerifiedPurchase,
            'status' => Review::STATUS_PENDING,
        ]);

        return back()->with('status', 'Спасибо! Ваш отзыв отправлен на модерацию.');
    }

    public function subscribeStock(StockSubscribeRequest $request, Product $product): RedirectResponse
    {
        StockSubscription::create([
            'product_id' => $product->id,
            'product_variant_id' => $request->input('product_variant_id'),
            'user_id' => Auth::id(),
            'email' => $request->input('email') ?? Auth::user()?->email,
            'phone' => $request->input('phone') ?? Auth::user()?->phone,
            'status' => 'pending',
        ]);

        return back()->with('status', 'Мы уведомим вас о поступлении товара на склад.');
    }
}

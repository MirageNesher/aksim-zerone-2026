<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Room;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $banners = Banner::query()
            ->where('is_active', true)
            ->where('position', 'hero')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort_order')
            ->get();

        $categories = Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $hits = Product::query()
            ->where('status', Product::STATUS_ACTIVE)
            ->where('is_hit', true)
            ->with(['images', 'category', 'variants.stocks.warehouse'])
            ->orderByDesc('sales_count')
            ->limit(8)
            ->get();

        $newProducts = Product::query()
            ->where('status', Product::STATUS_ACTIVE)
            ->where('is_new', true)
            ->with(['images', 'category', 'variants.stocks.warehouse'])
            ->latest('created_at')
            ->limit(8)
            ->get();

        $rooms = Room::query()
            ->where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('status', Product::STATUS_ACTIVE)])
            ->orderBy('sort_order')
            ->get();

        return view('home', compact('banners', 'categories', 'hits', 'newProducts', 'rooms'));
    }
}

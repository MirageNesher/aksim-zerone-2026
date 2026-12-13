<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(): View
    {
        $favorites = Auth::user()->favorites()
            ->with(['product.images', 'product.category', 'product.variants.stocks.warehouse'])
            ->latest()
            ->get();

        return view('favorites.index', compact('favorites'));
    }

    public function toggle(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $existing = Favorite::where('user_id', Auth::id())
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $favorited = false;
            $message = 'Товар удалён из избранного.';
        } else {
            Favorite::create([
                'user_id' => Auth::id(),
                'product_id' => $product->id,
            ]);
            $favorited = true;
            $message = 'Товар добавлен в избранное.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'favorited' => $favorited,
                'count' => Auth::user()->favorites()->count(),
            ]);
        }

        return back()->with('status', $message);
    }
}

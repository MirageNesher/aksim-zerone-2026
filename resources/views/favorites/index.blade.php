@extends('layouts.app')

@section('title', 'Избранные товары — MebelShop')

@section('content')
    @php
        $rCatalog = \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index') : '/catalog';
        $rFavToggle = \Illuminate\Support\Facades\Route::has('favorites.toggle') ? url('/favorites') : '/favorites/toggle';

        $items = isset($favorites) ? $favorites : (isset($products) ? $products : collect([
            (object)[
                'id' => 1, 'name' => 'Угловой диван «Сканди» велюр', 'slug' => 'divan-scandi',
                'base_price' => 289990, 'old_price' => 349990, 'rating_avg' => 4.9, 'reviews_count' => 18,
                'main_image' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=600&q=80',
            ],
        ]));
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h1 class="text-2xl sm:text-3xl font-bold text-stone-900">Избранное</h1>
            <span class="text-sm text-stone-500">Товаров: <strong class="text-stone-900">{{ $items->count() }}</strong></span>
        </div>

        @if($items->count() > 0)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($items as $fav)
                    @php
                        $product = $fav->product ?? $fav;
                        $pUrl = \Illuminate\Support\Facades\Route::has('product.show') ? route('product.show', $product->slug) : '/product/' . $product->slug;
                        $hasPriceDrop = !empty($product->old_price) && $product->old_price > $product->base_price;
                    @endphp

                    <div class="group bg-white rounded-2xl border border-stone-200/80 overflow-hidden hover:shadow-lg transition flex flex-col">
                        <div class="relative aspect-[4/3] overflow-hidden bg-stone-100">
                            <a href="{{ $pUrl }}" class="block w-full h-full">
                                <img src="{{ $product->main_image ?? 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=600&q=80' }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            </a>

                            @if($hasPriceDrop)
                                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold">
                                    Цена снизилась
                                </span>
                            @endif

                            <form action="{{ $rFavToggle }}/{{ $product->id ?? $item->id ?? 0 }}" method="POST" class="absolute top-3 right-3">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <button type="submit" aria-label="Удалить из избранного" class="w-10 h-10 rounded-full bg-white/95 hover:bg-red-50 text-red-500 shadow-xs flex items-center justify-center transition">
                                    ✕
                                </button>
                            </form>
                        </div>

                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="text-xs text-amber-500 font-bold mb-1">
                                    ★ {{ number_format($product->rating_avg ?? 4.8, 1) }}
                                </div>
                                <a href="{{ $pUrl }}" class="font-semibold text-stone-900 hover:text-brand-600 transition line-clamp-2 leading-snug">
                                    {{ $product->name }}
                                </a>
                            </div>

                            <div class="mt-4 pt-3 border-t border-stone-100 flex items-center justify-between gap-2">
                                <div>
                                    @if($hasPriceDrop)
                                        <div class="text-xs text-stone-400 line-through">{{ number_format($product->old_price, 0, '.', ' ') }} ₸</div>
                                    @endif
                                    <div class="text-lg font-bold text-stone-900">{{ number_format($product->base_price, 0, '.', ' ') }} ₸</div>
                                </div>
                                <a href="{{ $pUrl }}" class="inline-flex items-center justify-center px-3.5 h-11 rounded-xl bg-brand-50 text-brand-700 hover:bg-brand-500 hover:text-white font-medium text-sm transition">
                                    Выбрать
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-white rounded-2xl border border-stone-200/80 p-12 text-center max-w-xl mx-auto">
                <h2 class="text-xl font-bold text-stone-900 mb-2">Список избранного пуст</h2>
                <p class="text-sm text-stone-500 mb-6">Нажимайте на сердечко в карточках товаров, чтобы сохранить понравившиеся модели.</p>
                <a href="{{ $rCatalog }}" class="inline-flex items-center justify-center px-6 h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                    Перейти в каталог
                </a>
            </div>
        @endif
    </div>
@endsection
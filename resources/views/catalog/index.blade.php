@extends('layouts.app')

@section('title', ($currentCategory->name ?? 'Каталог мебели') . ' — MebelShop')

@section('content')
    @php
        $rHome = \Illuminate\Support\Facades\Route::has('home') ? route('home') : '/';
        $rCatalog = \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index') : '/catalog';
        $rFavToggle = \Illuminate\Support\Facades\Route::has('favorites.toggle') ? url('/favorites') : '/favorites/toggle';

        $demoTree = [
            (object)[
                'id' => 1, 'name' => 'Мягкая мебель', 'slug' => 'soft-furniture',
                'children' => [
                    (object)['id' => 11, 'name' => 'Прямые диваны', 'slug' => 'straight-sofas'],
                    (object)['id' => 12, 'name' => 'Угловые диваны', 'slug' => 'corner-sofas'],
                    (object)['id' => 13, 'name' => 'Кресла и пуфы', 'slug' => 'armchairs'],
                ]
            ],
            (object)[
                'id' => 2, 'name' => 'Спальня', 'slug' => 'spalnya',
                'children' => [
                    (object)['id' => 21, 'name' => 'Двуспальные кровати', 'slug' => 'double-beds'],
                    (object)['id' => 22, 'name' => 'Матрасы', 'slug' => 'mattresses'],
                    (object)['id' => 23, 'name' => 'Прикроватные тумбы', 'slug' => 'nightstands'],
                ]
            ],
            (object)[
                'id' => 3, 'name' => 'Столы и стулья', 'slug' => 'tables-chairs',
                'children' => [
                    (object)['id' => 31, 'name' => 'Обеденные столы', 'slug' => 'dining-tables'],
                    (object)['id' => 32, 'name' => 'Кухонные стулья', 'slug' => 'chairs'],
                ]
            ],
            (object)[
                'id' => 4, 'name' => 'Хранение', 'slug' => 'storage',
                'children' => [
                    (object)['id' => 41, 'name' => 'Шкафы-купе', 'slug' => 'wardrobes'],
                    (object)['id' => 42, 'name' => 'Комоды и стеллажи', 'slug' => 'dressers'],
                ]
            ],
        ];

        $demoColors = [
            (object)['id' => 1, 'name' => 'Бежевый', 'hex' => '#E5D3B3'],
            (object)['id' => 2, 'name' => 'Серый графит', 'hex' => '#4B5563'],
            (object)['id' => 3, 'name' => 'Терракота', 'hex' => '#B45309'],
            (object)['id' => 4, 'name' => 'Изумрудный', 'hex' => '#047857'],
            (object)['id' => 5, 'name' => 'Дуб натуральный', 'hex' => '#C19A6B'],
            (object)['id' => 6, 'name' => 'Чёрный', 'hex' => '#1C1917'],
        ];

        $demoMaterials = [
            (object)['id' => 1, 'name' => 'Велюр'],
            (object)['id' => 2, 'name' => 'Рогожка'],
            (object)['id' => 3, 'name' => 'Массив дуба'],
            (object)['id' => 4, 'name' => 'ЛДСП / МДФ'],
            (object)['id' => 5, 'name' => 'Металл'],
        ];

        $demoItems = collect([
            (object)[
                'id' => 1, 'name' => 'Угловой диван «Сканди» велюр', 'slug' => 'divan-scandi',
                'base_price' => 289990, 'old_price' => 349990, 'rating_avg' => 4.9, 'reviews_count' => 18,
                'main_image' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=600&q=80',
                'hover_image' => 'https://images.unsplash.com/photo-1493663284031-b7e3aefcae8e?w=600&q=80',
                'in_stock' => true, 'width_cm' => 245, 'depth_cm' => 160, 'height_cm' => 85
            ],
            (object)[
                'id' => 2, 'name' => 'Двуспальная кровать «Осло» 160×200', 'slug' => 'krovat-oslo',
                'base_price' => 189990, 'old_price' => null, 'rating_avg' => 4.8, 'reviews_count' => 12,
                'main_image' => 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?w=600&q=80',
                'hover_image' => 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?w=600&q=80',
                'in_stock' => true, 'width_cm' => 174, 'depth_cm' => 212, 'height_cm' => 105
            ],
            (object)[
                'id' => 3, 'name' => 'Обеденный стол «Лофт» дуб натуральный', 'slug' => 'stol-loft',
                'base_price' => 114500, 'old_price' => 135000, 'rating_avg' => 4.7, 'reviews_count' => 9,
                'main_image' => 'https://images.unsplash.com/photo-1530018607912-eff2daa1bac4?w=600&q=80',
                'hover_image' => 'https://images.unsplash.com/photo-1577140917170-285929fb55b7?w=600&q=80',
                'in_stock' => true, 'width_cm' => 160, 'depth_cm' => 90, 'height_cm' => 75
            ],
            (object)[
                'id' => 4, 'name' => 'Кресло для отдыха «Берген» терракота', 'slug' => 'kreslo-bergen',
                'base_price' => 84990, 'old_price' => null, 'rating_avg' => 5.0, 'reviews_count' => 21,
                'main_image' => 'https://images.unsplash.com/photo-1567538096630-e0c55bd6374c?w=600&q=80',
                'hover_image' => 'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=600&q=80',
                'in_stock' => true, 'width_cm' => 78, 'depth_cm' => 82, 'height_cm' => 92
            ],
            (object)[
                'id' => 5, 'name' => 'Шкаф распашной «Нордик» 3-створчатый', 'slug' => 'shkaf-nordic',
                'base_price' => 164000, 'old_price' => 192000, 'rating_avg' => 4.6, 'reviews_count' => 7,
                'main_image' => 'https://images.unsplash.com/photo-1595428774223-ef52624120d2?w=600&q=80',
                'hover_image' => 'https://images.unsplash.com/photo-1595428774223-ef52624120d2?w=600&q=80',
                'in_stock' => false, 'width_cm' => 150, 'depth_cm' => 58, 'height_cm' => 220
            ],
            (object)[
                'id' => 6, 'name' => 'Комод «Хюгге» на высоких ножках', 'slug' => 'komod-hygge',
                'base_price' => 79990, 'old_price' => null, 'rating_avg' => 4.9, 'reviews_count' => 14,
                'main_image' => 'https://images.unsplash.com/photo-1532372320572-cda25653a26d?w=600&q=80',
                'hover_image' => 'https://images.unsplash.com/photo-1532372320572-cda25653a26d?w=600&q=80',
                'in_stock' => true, 'width_cm' => 120, 'depth_cm' => 45, 'height_cm' => 82
            ],
        ]);

        $categoryTree = isset($categories) && count($categories) ? $categories : $demoTree;
        $filterColors = isset($colors) && count($colors) ? $colors : $demoColors;
        $filterMaterials = isset($materials) && count($materials) ? $materials : $demoMaterials;
        $items = isset($products) ? $products : $demoItems;

        $selectedColors = (array) request('colors', []);
        $selectedMaterials = (array) request('materials', []);
    @endphp

    <div x-data="{ mobileFiltersOpen: false }" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

        <nav aria-label="Хлебные крошки" class="flex items-center flex-wrap gap-2 text-xs sm:text-sm text-stone-500 mb-4">
            <a href="{{ $rHome }}" class="hover:text-brand-600 transition">Главная</a>
            <span>/</span>
            <a href="{{ $rCatalog }}" class="hover:text-brand-600 transition {{ !isset($currentCategory) ? 'text-stone-900 font-medium' : '' }}">Каталог</a>
            @if(isset($currentCategory))
                @if($currentCategory->parent)
                    <span>/</span>
                    <a href="{{ \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index', $currentCategory->parent->slug) : '/catalog/' . $currentCategory->parent->slug }}" class="hover:text-brand-600 transition">
                        {{ $currentCategory->parent->name }}
                    </a>
                @endif
                <span>/</span>
                <span class="text-stone-900 font-medium">{{ $currentCategory->name }}</span>
            @endif
        </nav>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-stone-200">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-stone-900">
                    {{ $currentCategory->name ?? (request('q') ? 'Поиск: «' . request('q') . '»' : 'Каталог мебели') }}
                </h1>
                <p class="text-sm text-stone-500 mt-1">
                    Найдено товаров: <span class="font-semibold text-stone-800">{{ method_exists($items, 'total') ? $items->total() : $items->count() }}</span>
                </p>
            </div>

            <div class="flex items-center gap-3">
                <button @click="mobileFiltersOpen = true" type="button" class="lg:hidden inline-flex items-center gap-2 px-4 h-11 rounded-xl bg-white border border-stone-300 text-sm font-medium text-stone-800 hover:border-brand-500 transition">
                    <svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Фильтры</span>
                </button>

                <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-2">
                    @foreach(request()->except(['sort', 'page']) as $key => $val)
                        @if(is_array($val))
                            @foreach($val as $subVal)
                                <input type="hidden" name="{{ $key }}[]" value="{{ $subVal }}">
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                        @endif
                    @endforeach
                    <label for="sort-select" class="hidden sm:inline text-sm text-stone-500">Сортировка:</label>
                    <select id="sort-select" name="sort" onchange="this.form.submit()" class="h-11 px-3.5 rounded-xl bg-white border border-stone-300 text-sm text-stone-800 outline-none focus:border-brand-500">
                        <option value="popular" {{ request('sort', 'popular') === 'popular' ? 'selected' : '' }}>По популярности</option>
                        <option value="price_asc" {{ request('sort') === 'price_asc' ? 'selected' : '' }}>Сначала дешевле</option>
                        <option value="price_desc" {{ request('sort') === 'price_desc' ? 'selected' : '' }}>Сначала дороже</option>
                        <option value="newest" {{ request('sort') === 'newest' ? 'selected' : '' }}>По новизне</option>
                        <option value="discount" {{ request('sort') === 'discount' ? 'selected' : '' }}>По размеру скидки</option>
                        <option value="rating" {{ request('sort') === 'rating' ? 'selected' : '' }}>По рейтингу</option>
                    </select>
                </form>
            </div>
        </div>

        @php
            $hasActiveFilters = request()->filled('q') || request()->filled('price_from') || request()->filled('price_to') || !empty($selectedColors) || !empty($selectedMaterials) || request('in_stock') || request('discount') || request()->filled('room');
        @endphp
        @if($hasActiveFilters)
            <div class="flex items-center flex-wrap gap-2 pt-4">
                <span class="text-xs text-stone-500 mr-1">Выбрано:</span>

                @if(request()->filled('q'))
                    <a href="{{ request()->fullUrlWithoutQuery(['q', 'page']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-brand-50 text-brand-700 text-xs font-medium hover:bg-brand-100">
                        ?????: ?{{ request('q') }}? <span>?</span>
                    </a>
                @endif

                @if(request()->filled('q'))
                    <a href="{{ request()->fullUrlWithoutQuery(['q', 'page']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-brand-50 text-brand-700 text-xs font-medium hover:bg-brand-100">
                        Поиск: «{{ request('q') }}» <span>×</span>
                    </a>
                @endif

                @if(request()->filled('price_from'))
                    <a href="{{ request()->fullUrlWithoutQuery(['price_from', 'page']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-brand-50 text-brand-700 text-xs font-medium hover:bg-brand-100">
                        От {{ number_format((int)request('price_from'), 0, '.', ' ') }} ₸ <span>×</span>
                    </a>
                @endif

                @if(request()->filled('price_to'))
                    <a href="{{ request()->fullUrlWithoutQuery(['price_to', 'page']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-brand-50 text-brand-700 text-xs font-medium hover:bg-brand-100">
                        До {{ number_format((int)request('price_to'), 0, '.', ' ') }} ₸ <span>×</span>
                    </a>
                @endif

                @if(request('in_stock'))
                    <a href="{{ request()->fullUrlWithoutQuery(['in_stock', 'page']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-brand-50 text-brand-700 text-xs font-medium hover:bg-brand-100">
                        В наличии <span>×</span>
                    </a>
                @endif

                @if(request('discount'))
                    <a href="{{ request()->fullUrlWithoutQuery(['discount', 'page']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-brand-50 text-brand-700 text-xs font-medium hover:bg-brand-100">
                        Со скидкой <span>×</span>
                    </a>
                @endif

                @if(request()->filled('room'))
                    <a href="{{ request()->fullUrlWithoutQuery(['room', 'page']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-brand-50 text-brand-700 text-xs font-medium hover:bg-brand-100">
                        Комната: {{ request('room') }} <span>×</span>
                    </a>
                @endif

                <a href="{{ url()->current() }}" class="text-xs text-stone-500 hover:text-stone-900 underline ml-2">
                    Сбросить все
                </a>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8 mt-6">

            <aside :class="mobileFiltersOpen ? 'fixed inset-0 z-50 bg-stone-950/50 flex justify-end' : 'hidden lg:block'"
                   @click.self="mobileFiltersOpen = false">
                <div :class="mobileFiltersOpen ? 'w-full max-w-sm bg-white h-full overflow-y-auto p-6 shadow-xl' : 'space-y-6'">

                    <div x-show="mobileFiltersOpen" class="flex items-center justify-between pb-4 mb-4 border-b border-stone-200 lg:hidden">
                        <h2 class="text-lg font-bold text-stone-900">Фильтры и категории</h2>
                        <button @click="mobileFiltersOpen = false" class="w-10 h-10 rounded-lg bg-stone-100 flex items-center justify-center text-stone-700">✕</button>
                    </div>

                    <div class="bg-white rounded-2xl border border-stone-200/80 p-5">
                        <h3 class="font-bold text-stone-900 text-sm uppercase tracking-wider mb-3">Категории</h3>
                        <ul class="space-y-2.5 text-sm">
                            @foreach($categoryTree as $parentCat)
                                <li x-data="{ open: {{ (isset($currentCategory) && ($currentCategory->id === $parentCat->id || $currentCategory->parent_id === $parentCat->id)) ? 'true' : 'true' }} }">
                                    <div class="flex items-center justify-between">
                                        <a href="{{ \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index', $parentCat->slug) : '/catalog/' . $parentCat->slug }}"
                                           class="font-medium {{ (isset($currentCategory) && $currentCategory->slug === $parentCat->slug) ? 'text-brand-600 font-semibold' : 'text-stone-800 hover:text-brand-600' }}">
                                            {{ $parentCat->name }}
                                        </a>
                                        @if(!empty($parentCat->children) && count($parentCat->children))
                                            <button type="button" @click="open = !open" class="p-1 text-stone-400 hover:text-stone-700">
                                                <span x-text="open ? '−' : '+'"></span>
                                            </button>
                                        @endif
                                    </div>
                                    @if(!empty($parentCat->children) && count($parentCat->children))
                                        <ul x-show="open" class="mt-1.5 pl-3 border-l border-stone-200 space-y-1.5 text-stone-600">
                                            @foreach($parentCat->children as $childCat)
                                                <li>
                                                    <a href="{{ \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index', $childCat->slug) : '/catalog/' . $childCat->slug }}"
                                                       class="block py-0.5 {{ (isset($currentCategory) && $currentCategory->slug === $childCat->slug) ? 'text-brand-600 font-semibold' : 'hover:text-brand-600' }}">
                                                        {{ $childCat->name }}
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <form method="GET" action="{{ url()->current() }}" class="bg-white rounded-2xl border border-stone-200/80 p-5 space-y-6 mt-6">
                        @if(request()->filled('sort'))
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                        @endif
                        @if(request()->filled('q'))
                            <input type="hidden" name="q" value="{{ request('q') }}">
                        @endif

                        <div>
                            <h3 class="font-bold text-stone-900 text-sm uppercase tracking-wider mb-3">Цена, ₸</h3>
                            <div class="grid grid-cols-2 gap-2.5">
                                <input type="number" name="price_from" value="{{ request('price_from') }}" placeholder="От 15 000" min="0"
                                       class="w-full px-3 h-11 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                                <input type="number" name="price_to" value="{{ request('price_to') }}" placeholder="До 900 000" min="0"
                                       class="w-full px-3 h-11 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                            </div>
                        </div>

                        <div>
                            <h3 class="font-bold text-stone-900 text-sm uppercase tracking-wider mb-3">Цвет</h3>
                            <div class="flex flex-wrap gap-2.5">
                                @foreach($filterColors as $color)
                                    <label class="cursor-pointer group relative" title="{{ $color->name }}">
                                        <input type="checkbox" name="colors[]" value="{{ $color->id }}"
                                               {{ in_array((string)$color->id, array_map('strval', $selectedColors)) ? 'checked' : '' }}
                                               class="peer sr-only">
                                        <span class="w-9 h-9 rounded-full border-2 border-stone-200 peer-checked:border-brand-500 peer-checked:ring-2 peer-checked:ring-brand-500/30 flex items-center justify-center transition block"
                                              style="background-color: {{ $color->hex }}">
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <h3 class="font-bold text-stone-900 text-sm uppercase tracking-wider mb-3">Материал</h3>
                            <div class="space-y-2">
                                @foreach($filterMaterials as $mat)
                                    <label class="flex items-center gap-2.5 text-sm text-stone-700 cursor-pointer min-h-[32px]">
                                        <input type="checkbox" name="materials[]" value="{{ $mat->id }}"
                                               {{ in_array((string)$mat->id, array_map('strval', $selectedMaterials)) ? 'checked' : '' }}
                                               class="w-4 h-4 rounded border-stone-300 text-brand-500 focus:ring-brand-500">
                                        <span>{{ $mat->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="space-y-2.5 pt-2 border-t border-stone-100">
                            <label class="flex items-center gap-2.5 text-sm text-stone-800 font-medium cursor-pointer min-h-[36px]">
                                <input type="checkbox" name="in_stock" value="1" {{ request('in_stock') ? 'checked' : '' }}
                                       class="w-4 h-4 rounded border-stone-300 text-brand-500 focus:ring-brand-500">
                                <span>Только в наличии</span>
                            </label>
                            <label class="flex items-center gap-2.5 text-sm text-stone-800 font-medium cursor-pointer min-h-[36px]">
                                <input type="checkbox" name="discount" value="1" {{ request('discount') ? 'checked' : '' }}
                                       class="w-4 h-4 rounded border-stone-300 text-brand-500 focus:ring-brand-500">
                                <span>Товары со скидкой</span>
                            </label>
                        </div>

                        <div class="space-y-2 pt-2">
                            <button type="submit" class="w-full h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                                Применить фильтры
                            </button>
                            <a href="{{ url()->current() }}" class="w-full h-11 rounded-xl border border-stone-200 hover:bg-stone-50 text-stone-600 font-medium text-sm flex items-center justify-center transition">
                                Сбросить
                            </a>
                        </div>
                    </form>
                </div>
            </aside>

            <div class="lg:col-span-3">
                @if($items->count() > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                        @foreach($items as $product)
                            @php
                                $pUrl = \Illuminate\Support\Facades\Route::has('product.show') ? route('product.show', $product->slug) : '/product/' . $product->slug;
                                $img1 = $product->main_image ?? 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=600&q=80';
                                $img2 = $product->hover_image ?? (($product->images[1] ?? null)->url ?? $img1);
                                $isAvailable = (isset($product->variants) && $product->variants->count() > 0 ? $product->variants->sum(fn($v) => max(0, (int)($v->available_stock ?? (($v->stock ?? 0) - ($v->reserved_stock ?? 0))))) > 0 : (bool)($product->in_stock ?? false));@endphp
                            <div class="group bg-white rounded-2xl border border-stone-200/80 overflow-hidden hover:shadow-lg transition flex flex-col">
                                <div class="relative aspect-[4/3] overflow-hidden bg-stone-100">
                                    <a href="{{ $pUrl }}" class="block w-full h-full">
                                        <img src="{{ $img1 }}" alt="{{ $product->name }}" loading="lazy" class="w-full h-full object-cover transition-opacity duration-300 group-hover:opacity-0">
                                        <img src="{{ $img2 }}" alt="{{ $product->name }}" loading="lazy" class="w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                                    </a>

                                    @if(!empty($product->old_price) && $product->old_price > $product->base_price)
                                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-red-600 text-white text-xs font-bold">
                                            -{{ round((1 - $product->base_price / $product->old_price) * 100) }}%
                                        </span>
                                    @endif

                                    <form action="{{ $rFavToggle }}/{{ $product->id ?? $item->id ?? 0 }}" method="POST" class="absolute top-3 right-3">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <button type="submit" aria-label="В избранное" class="w-10 h-10 rounded-full bg-white/90 hover:bg-white text-stone-600 hover:text-red-500 shadow-xs flex items-center justify-center transition">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>

                                <div class="p-4 flex-1 flex flex-col justify-between">
                                    <div>
                                        <div class="flex items-center justify-between text-xs mb-1.5">
                                            <span class="text-amber-500 font-bold">★ {{ number_format($product->rating_avg ?? 4.8, 1) }} <span class="text-stone-400 font-normal">({{ $product->reviews_count ?? 0 }})</span></span>
                                            @if($isAvailable)
                                                <span class="text-emerald-600 font-medium">● В наличии</span>
                                            @else
                                                <span class="text-stone-400">Под заказ</span>
                                            @endif
                                        </div>

                                        <a href="{{ $pUrl }}" class="font-semibold text-stone-900 hover:text-brand-600 transition line-clamp-2 leading-snug">
                                            {{ $product->name }}
                                        </a>

                                        @if(!empty($product->width_cm))
                                            <p class="text-xs text-stone-400 mt-1.5">
                                                Ш×Г×В: {{ $product->width_cm }}×{{ $product->depth_cm }}×{{ $product->height_cm }} см
                                            </p>
                                        @endif
                                    </div>

                                    <div class="mt-4 pt-3 border-t border-stone-100 flex items-center justify-between gap-2">
                                        <div>
                                            @if(!empty($product->old_price) && $product->old_price > $product->base_price)
                                                <div class="text-xs text-stone-400 line-through">{{ number_format($product->old_price, 0, '.', ' ') }} ₸</div>
                                            @endif
                                            <div class="text-lg font-bold text-stone-900">{{ number_format($product->base_price, 0, '.', ' ') }} ₸</div>
                                        </div>
                                        <a href="{{ $pUrl }}" class="inline-flex items-center justify-center px-3.5 h-11 rounded-xl bg-brand-50 text-brand-700 hover:bg-brand-500 hover:text-white font-medium text-sm transition">
                                            Подробнее
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if(method_exists($items, 'links'))
                        <div class="mt-8">
                            {{ $items->withQueryString()->links() }}
                        </div>
                    @endif
                @else
                    <div class="bg-white rounded-2xl border border-stone-200/80 p-12 text-center">
                        <h3 class="text-lg font-bold text-stone-900 mb-2">По выбранным параметрам ничего не найдено</h3>
                        <p class="text-sm text-stone-500 mb-6">Попробуйте изменить диапазон цен или сбросить часть фильтров.</p>
                        <a href="{{ url()->current() }}" class="inline-flex items-center justify-center px-6 h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                            Сбросить все фильтры
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

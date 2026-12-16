@extends('layouts.app')

@section('title', ($product->name ?? 'Угловой диван «Сканди»') . ' — MebelShop')

@section('content')
    @php
        $rHome = \Illuminate\Support\Facades\Route::has('home') ? route('home') : '/';
        $rCatalog = \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index') : '/catalog';
        $rCartAdd = \Illuminate\Support\Facades\Route::has('cart.add') ? route('cart.add') : '/cart/add';
        $rFavToggle = \Illuminate\Support\Facades\Route::has('favorites.toggle') ? url('/favorites') : '/favorites/toggle';
        $rReviewsStore = isset($product->id) && \Illuminate\Support\Facades\Route::has('reviews.store') ? route('reviews.store', $product->id) : '/product/1/reviews';
        $rStockSubscribe = isset($product->id) && \Illuminate\Support\Facades\Route::has('stock.subscribe') ? route('stock.subscribe', $product->id) : '/product/1/subscribe';
        $rDeliveryCalc = \Illuminate\Support\Facades\Route::has('delivery.calculate') ? route('delivery.calculate') : '/delivery/calculate';

        $inFavorite = (bool) ($isFavorite ?? false);
        $cartVariantQty = [];
        try {
            $activeCart = app(\App\Services\Cart\CartService::class)->getOrCreateCart();
            foreach ($activeCart->items as $cItem) {
                $vKey = (int) ($cItem->product_variant_id ?? 0);
                $cartVariantQty[$vKey] = ($cartVariantQty[$vKey] ?? 0) + (int) $cItem->quantity;
            }
        } catch (\Throwable $e) {
            $cartVariantQty = [];
        }

        $item = $product ?? (object)[
            'id' => 1,
            'name' => 'Угловой диван «Сканди» велюр',
            'slug' => 'divan-scandi',
            'description' => 'Современный угловой диван в скандинавском стиле с глубокой посадкой и износостойкой обивкой из микровелюра. Надёжный каркас из массива сосны и берёзовой фанеры выдерживает ежедневные нагрузки. Оснащён механизмом трансформации «Дельфин» для просторного спального места и вместительным бельевым ящиком.',
            'base_price' => 289990,
            'old_price' => 349990,
            'main_image' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=1000&q=85',
            'width_cm' => 245,
            'depth_cm' => 160,
            'height_cm' => 85,
            'rating_avg' => 4.9,
            'reviews_count' => 3,
            'category' => (object)['name' => 'Угловые диваны', 'slug' => 'corner-sofas'],
        ];

        $gallery = (isset($item->images) && count($item->images) > 0)
            ? collect($item->images)->pluck('url')->toArray()
            : [
                $item->main_image ?? 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=1000&q=85',
                'https://images.unsplash.com/photo-1493663284031-b7e3aefcae8e?w=1000&q=85',
                'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?w=1000&q=85',
                'https://images.unsplash.com/photo-1567538096630-e0c55bd6374c?w=1000&q=85',
            ];

        $rawVariants = (isset($item->variants) && count($item->variants) > 0)
            ? $item->variants
            : collect([
                (object)[
                    'id' => 101, 'sku' => 'MB-SC-01', 'price' => 289990, 'old_price' => 349990,
                    'size_label' => '245×160 см', 'available_stock' => 5,
                    'color' => (object)['name' => 'Изумрудный', 'hex' => '#047857'],
                    'material' => (object)['name' => 'Микровелюр']
                ],
                (object)[
                    'id' => 102, 'sku' => 'MB-SC-02', 'price' => 294990, 'old_price' => 349990,
                    'size_label' => '245×160 см', 'available_stock' => 2,
                    'color' => (object)['name' => 'Бежевый песок', 'hex' => '#E5D3B3'],
                    'material' => (object)['name' => 'Рогожка']
                ],
                (object)[
                    'id' => 103, 'sku' => 'MB-SC-03', 'price' => 319990, 'old_price' => null,
                    'size_label' => '280×175 см', 'available_stock' => 0,
                    'color' => (object)['name' => 'Серый графит', 'hex' => '#4B5563'],
                    'material' => (object)['name' => 'Микровелюр']
                ],
            ]);

        $firstInStockIdx = collect($rawVariants)->values()->search(fn($v) => (int)($v->available_stock ?? (($v->stock ?? 0) - ($v->reserved_stock ?? 0))) > 0);
        $initialVariantIdx = $firstInStockIdx !== false ? $firstInStockIdx : 0;
        $variantsPayload = collect($rawVariants)->map(function ($v) {
            return [
                'id' => $v->id,
                'sku' => $v->sku ?? 'MB-000',
                'price' => (float) $v->price,
                'old_price' => $v->old_price ? (float) $v->old_price : null,
                'size' => $v->size_label ?? 'Стандарт',
                'stock' => (int) ($v->available_stock ?? 0),
                'color_name' => $v->color->name ?? 'Базовый',
                'color_hex' => $v->color->hex ?? '#D6D3D1',
                'material' => $v->material->name ?? 'Ткань',
            ];
        })->values();

        $servicesList = (isset($item->services) && count($item->services) > 0)
            ? $item->services
            : collect([
                (object)['id' => 1, 'name' => 'Профессиональная сборка', 'price' => 12000],
                (object)['id' => 2, 'name' => 'Подъём на этаж (при отсутствии лифта)', 'price' => 5000],
                (object)['id' => 3, 'name' => 'Вывоз и утилизация старой мебели', 'price' => 15000],
            ]);

        $servicesPayload = collect($servicesList)->map(function ($s) {
            return [
                'id' => $s->id,
                'name' => $s->name,
                'price' => (float) $s->price,
            ];
        })->values();

        $reviewsList = (isset($item->reviews) && count($item->reviews) > 0)
            ? $item->reviews
            : collect([
                (object)[
                    'id' => 1, 'author_name' => 'Айгерим К.', 'rating' => 5,
                    'comment' => 'Очень удобный диван, ткань приятная на ощупь и легко чистится влажной салфеткой. Доставили по Алматы на следующий день, ребята собрали за 20 минут.',
                    'is_verified_purchase' => true, 'created_at' => '18.11.2026'
                ],
                (object)[
                    'id' => 2, 'author_name' => 'Данияр М.', 'rating' => 5,
                    'comment' => 'Брал в гостиную, цвет вживую даже благороднее, чем на фото. Спальное место ровное, стыки не чувствуются.',
                    'is_verified_purchase' => true, 'created_at' => '05.11.2026'
                ],
                (object)[
                    'id' => 3, 'author_name' => 'Елена С.', 'rating' => 4,
                    'comment' => 'Качество каркаса отличное, подушки упругие. Сняли одну звезду только за то, что курьер позвонил за 20 минут вместо часа.',
                    'is_verified_purchase' => false, 'created_at' => '29.10.2026'
                ],
            ]);

        $similarList = (isset($similarProducts) && count($similarProducts) > 0)
            ? $similarProducts
            : collect([
                (object)[
                    'id' => 4, 'name' => 'Кресло для отдыха «Берген» терракота', 'slug' => 'kreslo-bergen',
                    'base_price' => 84990, 'old_price' => null, 'rating_avg' => 5.0, 'reviews_count' => 21,
                    'main_image' => 'https://images.unsplash.com/photo-1567538096630-e0c55bd6374c?w=600&q=80'
                ],
                (object)[
                    'id' => 3, 'name' => 'Обеденный стол «Лофт» дуб натуральный', 'slug' => 'stol-loft',
                    'base_price' => 114500, 'old_price' => 135000, 'rating_avg' => 4.7, 'reviews_count' => 9,
                    'main_image' => 'https://images.unsplash.com/photo-1530018607912-eff2daa1bac4?w=600&q=80'
                ],
                (object)[
                    'id' => 6, 'name' => 'Комод «Хюгге» на высоких ножках', 'slug' => 'komod-hygge',
                    'base_price' => 79990, 'old_price' => null, 'rating_avg' => 4.9, 'reviews_count' => 14,
                    'main_image' => 'https://images.unsplash.com/photo-1532372320572-cda25653a26d?w=600&q=80'
                ],
                (object)[
                    'id' => 2, 'name' => 'Двуспальная кровать «Осло» 160×200', 'slug' => 'krovat-oslo',
                    'base_price' => 189990, 'old_price' => null, 'rating_avg' => 4.8, 'reviews_count' => 12,
                    'main_image' => 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?w=600&q=80'
                ],
            ]);
    @endphp

    <script>
        window.__productShowConfig = {
            images: @json($gallery),
            variants: @json($variantsPayload),
            services: @json($servicesPayload),
            deliveryUrl: @json($rDeliveryCalc),
            productId: {{ (int) ($item->id ?? 1) }}
        };
    </script>
@php
    $variantPhotos = [];
    if (isset($item)) {
        $imageColumns = \Illuminate\Support\Facades\Schema::hasTable('product_images')
            ? \Illuminate\Support\Facades\Schema::getColumnListing('product_images')
            : [];
        $urlColumn = null;
        foreach (['path', 'url', 'image', 'file_path'] as $column) {
            if (in_array($column, $imageColumns, true)) { $urlColumn = $column; break; }
        }
        $variantImageRows = ($urlColumn && in_array('variant_id', $imageColumns, true))
            ? \Illuminate\Support\Facades\DB::table('product_images')
                ->where('product_id', $item->id)
                ->whereNotNull('variant_id')
                ->pluck($urlColumn, 'variant_id')
                ->toArray()
            : [];
        foreach ($rawVariants ?? ($item->variants ?? []) as $rawVariant) {
            $variantId = is_object($rawVariant) ? ($rawVariant->id ?? null) : ($rawVariant['id'] ?? null);
            $variantImage = ($variantId && isset($variantImageRows[$variantId]))
                ? $variantImageRows[$variantId]
                : (is_object($rawVariant) ? ($rawVariant->image ?? null) : ($rawVariant['image'] ?? null));
            if ($variantId !== null && $variantImage) {
                $variantPhotos[(string)$variantId] = str_starts_with($variantImage, 'http') ? $variantImage : asset(ltrim($variantImage, '/'));
            }
        }
    }
@endphp
<script>
(function () {
    const cfg = window.__productShowConfig;
    const photoMap = @json($variantPhotos);
    if (!cfg || !Array.isArray(cfg.variants)) return;
    cfg.images = Array.isArray(cfg.images) ? Array.from(new Set(cfg.images)) : [];
    cfg.variants.forEach(function (v, idx) {
        let url = photoMap[String(v.id)] || v.image || null;
        if (!url && cfg.images.length > 0) {
            url = cfg.images[idx % cfg.images.length];
        }
        if (url) {
            v.image = url;
            if (!cfg.images.includes(url)) {
                cfg.images.push(url);
            }
        }
    });
})();
</script>
<div x-data="{
            images: window.__productShowConfig.images,
            variants: window.__productShowConfig.variants,
            services: window.__productShowConfig.services,
            activeImage: 0,
            lightboxOpen: false,
            selectedVariantIndex: 0,
            selectedServices: [],
            qty: 1,
            activeTab: 'description',
            cityId: '1',
            deliveryText: 'Алматы: 5 000 ₸ (бесплатно от 200 000 ₸) · 1–2 дня',
            deliveryLoading: false,
            get currentVariant() {
                return this.variants[this.selectedVariantIndex] || this.variants[0];
            },
            get servicesTotal() {
                return this.services
                    .filter(s => this.selectedServices.includes(s.id))
                    .reduce((sum, s) => sum + s.price, 0);
            },
            get totalPrice() {
                return (this.currentVariant.price * this.qty) + this.servicesTotal;
            },
            formatPrice(val) {
                return Math.round(val).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₸';
            },
            selectVariant(idx) {
                this.selectedVariantIndex = idx;
            const variantPhoto = this.variants[idx]?.image;
            if (variantPhoto) {
                let imageIndex = this.images.indexOf(variantPhoto);
                if (imageIndex === -1) { this.images.push(variantPhoto); imageIndex = this.images.length - 1; }
                this.activeImage = imageIndex;
            }
                this.qty = 1;
            },
            async calcDelivery() {
                this.deliveryLoading = true;
                const fallbackMap = {
                    '1': 'Алматы: 5 000 ₸ (бесплатно от 200 000 ₸) · 1–2 дня',
                    '2': 'Астана: 14 000 ₸ · 3–5 рабочих дней',
                    '3': 'Шымкент: 12 000 ₸ · 3–4 рабочих дня',
                    '4': 'Караганда: 13 500 ₸ · 3–5 рабочих дней'
                };
                try {
                    const url = `${window.__productShowConfig.deliveryUrl}?city_id=${this.cityId}&product_id=${window.__productShowConfig.productId}`;
                    const res = await fetch(url);
                    if (res.ok) {
                        const data = await res.json();
                        this.deliveryText = data.message || `${data.city}: ${this.formatPrice(data.price)} · ${data.days}`;
                    } else {
                        this.deliveryText = fallbackMap[this.cityId] || fallbackMap['1'];
                    }
                } catch (e) {
                    this.deliveryText = fallbackMap[this.cityId] || fallbackMap['1'];
                } finally {
                    this.deliveryLoading = false;
                }
            }
         }"
         class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-20 md:pb-8">

        <nav aria-label="Хлебные крошки" class="flex items-center flex-wrap gap-2 text-xs sm:text-sm text-stone-500 mb-6">
            <a href="{{ $rHome }}" class="hover:text-brand-600 transition">Главная</a>
            <span>/</span>
            <a href="{{ $rCatalog }}" class="hover:text-brand-600 transition">Каталог</a>
            @if(!empty($item->category))
                <span>/</span>
                <a href="{{ \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index', $item->category->slug) : '/catalog/' . $item->category->slug }}" class="hover:text-brand-600 transition">
                    {{ $item->category->name }}
                </a>
            @endif
            <span>/</span>
            <span class="text-stone-900 font-medium truncate max-w-[220px] sm:max-w-none">{{ $item->name }}</span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">

            <div class="lg:col-span-7 space-y-4">
                <div @click="lightboxOpen = true" class="relative aspect-[4/3] rounded-2xl overflow-hidden bg-white border border-stone-200/80 cursor-zoom-in group">
                    <img :src="images[activeImage]" alt="{{ $item->name }}" class="w-full h-full object-cover">
                    <span class="absolute bottom-4 right-4 px-3 py-1.5 rounded-lg bg-stone-900/75 text-white text-xs font-medium backdrop-blur opacity-90 group-hover:opacity-100 transition">
                        Нажмите для увеличения
                    </span>
                </div>

                <div class="grid grid-cols-4 sm:grid-cols-5 gap-3">
                    <template x-for="(img, idx) in images" :key="idx">
                        <button type="button"
                                @click="activeImage = idx"
                                :class="activeImage === idx ? 'border-brand-500 ring-2 ring-brand-500/30' : 'border-stone-200 opacity-75 hover:opacity-100'"
                                class="aspect-[4/3] rounded-xl overflow-hidden border-2 bg-white transition">
                            <img :src="img" alt="{{ $item->name }}" class="w-full h-full object-cover">
                        </button>
                    </template>
                </div>
            </div>

            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white rounded-2xl border border-stone-200/80 p-6 space-y-5">

                    <div class="flex items-center justify-between text-xs text-stone-500">
                        <span>Артикул: <strong class="text-stone-800" x-text="currentVariant.sku"></strong></span>
                        <div class="flex items-center gap-3">
                            <span class="text-amber-500 font-bold">★ {{ number_format($item->rating_avg ?? 4.9, 1) }} <span class="text-stone-400 font-normal">({{ $item->reviews_count ?? count($reviewsList) }})</span></span>
                            <form action="{{ $rFavToggle }}/{{ $product->id ?? $item->id ?? 0 }}" method="POST">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $item->id }}">
                                <button type="submit" aria-label="{{ $inFavorite ? 'В избранном' : 'В избранное' }}"
                                        class="inline-flex items-center gap-1.5 px-3 h-10 rounded-xl border transition text-xs font-semibold {{ $inFavorite ? 'border-red-200 bg-red-50 text-red-600 hover:bg-red-100' : 'border-stone-200 hover:border-red-300 text-stone-600 hover:text-red-500' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="{{ $inFavorite ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                    </svg>
                                    <span>{{ $inFavorite ? 'В избранном' : 'В избранное' }}</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-bold text-stone-900 leading-tight">{{ $item->name }}</h1>

                    <div class="flex items-baseline gap-3 pt-1">
                        <span class="text-3xl font-bold text-stone-900" x-text="formatPrice(currentVariant.price)"></span>
                        <template x-if="currentVariant.old_price && currentVariant.old_price > currentVariant.price">
                            <span class="text-base text-stone-400 line-through" x-text="formatPrice(currentVariant.old_price)"></span>
                        </template>
                    </div>

                    <div>
                        <template x-if="currentVariant.stock > 0">
                            <span class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 bg-emerald-50 px-3 py-1 rounded-lg">
                                ● В наличии (<span x-text="currentVariant.stock"></span> шт.)
                            </span>
                        </template>
                        <template x-if="currentVariant.stock <= 0">
                            <span class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-600 bg-stone-100 px-3 py-1 rounded-lg">
                                ● Нет в наличии
                            </span>
                        </template>
                    </div>

                    <div class="space-y-4 pt-3 border-t border-stone-100">
                        <div>
                            <div class="text-xs text-stone-500 mb-2">
                                Цвет: <strong class="text-stone-900" x-text="currentVariant.color_name"></strong>
                            </div>
                            <div class="flex flex-wrap gap-2.5">
                                <template x-for="(v, idx) in variants" :key="v.id">
                                    <button type="button"
                                            @click="selectVariant(idx)"
                                            :title="v.color_name"
                                            :class="selectedVariantIndex === idx ? 'border-brand-500 ring-2 ring-brand-500/30 scale-105' : 'border-stone-200'"
                                            class="w-10 h-10 rounded-full border-2 transition"
                                            :style="`background-color: ${v.color_hex}`">
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div>
                            <div class="text-xs text-stone-500 mb-2">
                                Исполнение (материал и размер): <strong class="text-stone-900" x-text="`${currentVariant.material}, ${currentVariant.size}`"></strong>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="(v, idx) in variants" :key="'pill-' + v.id">
                                    <button type="button"
                                            @click="selectVariant(idx)"
                                            :class="selectedVariantIndex === idx ? 'border-brand-500 bg-brand-50 text-brand-700 font-semibold' : 'border-stone-200 text-stone-700 hover:border-stone-300'"
                                            class="px-3.5 py-2 rounded-xl border text-xs transition min-h-[40px]">
                                        <span x-text="`${v.material} · ${v.size}`"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2.5 pt-3 border-t border-stone-100">
                        <div class="text-xs font-bold uppercase tracking-wider text-stone-500">Дополнительные услуги</div>
                        <template x-for="service in services" :key="service.id">
                            <label class="flex items-center justify-between gap-3 p-2.5 rounded-xl border border-stone-200/80 hover:border-brand-500/40 cursor-pointer transition min-h-[44px]">
                                <div class="flex items-center gap-2.5">
                                    <input type="checkbox" :value="service.id" x-model.number="selectedServices" class="w-4 h-4 rounded border-stone-300 text-brand-500 focus:ring-brand-500">
                                    <span class="text-sm text-stone-800" x-text="service.name"></span>
                                </div>
                                <span class="text-xs font-semibold text-stone-700 whitespace-nowrap" x-text="`+ ${formatPrice(service.price)}`"></span>
                            </label>
                        </template>
                    </div>

                    <template x-if="currentVariant.stock > 0">
                        <form id="add-to-cart-form" action="{{ $rCartAdd }}" method="POST" class="space-y-4 pt-3 border-t border-stone-100">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $item->id }}"><input type="hidden" name="product_variant_id" :value="currentVariant.id">
                            <template x-for="sId in selectedServices" :key="'input-s-' + sId">
                                <input type="hidden" name="service_ids[]" :value="sId">
                            </template>

                            <div class="flex items-center justify-between text-sm text-stone-600">
                                <span>Итого с услугами:</span>
                                <span class="text-xl font-bold text-stone-900" x-text="formatPrice(totalPrice)"></span>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="flex items-center border border-stone-300 rounded-xl h-12 bg-stone-50">
                                    <button type="button" @click="if(qty > 1) qty--" class="w-11 h-full flex items-center justify-center text-lg font-bold text-stone-600 hover:text-stone-900">−</button>
                                    <input type="number" name="quantity" x-model.number="qty" min="1" :max="currentVariant.stock" class="w-12 text-center bg-transparent text-sm font-semibold outline-none">
                                    <button type="button" @click="if(qty < currentVariant.stock) qty++" class="w-11 h-full flex items-center justify-center text-lg font-bold text-stone-600 hover:text-stone-900">+</button>
                                </div>

                                <button type="submit"
                                        x-data="{ cartMap: @js($cartVariantQty) }"
                                        :class="(cartMap[currentVariant.id] || 0) > 0 ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-brand-500 hover:bg-brand-600'"
                                        class="flex-1 h-12 rounded-xl text-white font-semibold text-sm sm:text-base transition shadow-xs">
                                    <span x-text="(cartMap[currentVariant.id] || 0) > 0 ? 'В корзине (' + cartMap[currentVariant.id] + ' шт.) · Добавить ещё' : 'Добавить в корзину'">Добавить в корзину</span>
                                </button>
                            </div>
                        </form>
                    </template>

                    <template x-if="currentVariant.stock <= 0">
                        <form action="{{ $rStockSubscribe }}" method="POST" class="space-y-3 pt-3 border-t border-stone-100 bg-stone-50 p-4 rounded-xl">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $item->id }}"><input type="hidden" name="product_variant_id" :value="currentVariant.id">
                            <div class="text-sm font-semibold text-stone-900">Сообщить о поступлении на склад</div>
                            <p class="text-xs text-stone-500">Оставьте телефон или e-mail — мы отправим уведомление, как только модель появится.</p>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input type="text" name="email" required placeholder="+7 (777) 000-00-00 или email"
                                       class="flex-1 h-11 px-3.5 rounded-xl bg-white border border-stone-300 text-sm outline-none focus:border-brand-500">
                                <button type="submit" class="h-11 px-5 rounded-xl bg-stone-900 hover:bg-stone-800 text-white text-sm font-semibold transition">
                                    Уведомить
                                </button>
                            </div>
                        </form>
                    </template>
                </div>

                <div class="bg-white rounded-2xl border border-stone-200/80 p-5 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm font-semibold text-stone-900">Расчёт доставки:</span>
                        <select x-model="cityId" @change="calcDelivery()" class="h-10 px-3 rounded-xl border border-stone-300 text-sm bg-white outline-none focus:border-brand-500">
                            <option value="1">г. Алматы</option>
                            <option value="2">г. Астана</option>
                            <option value="3">г. Шымкент</option>
                            <option value="4">г. Караганда</option>
                        </select>
                    </div>
                    <p class="text-xs text-stone-600" x-text="deliveryLoading ? 'Рассчитываем стоимость...' : deliveryText"></p>
                </div>
            </div>
        </div>

        <div class="mt-12 bg-white rounded-2xl border border-stone-200/80 overflow-hidden">
            <div class="flex border-b border-stone-200 overflow-x-auto">
                <button type="button" @click="activeTab = 'description'"
                        :class="activeTab === 'description' ? 'border-brand-500 text-brand-600 font-semibold' : 'border-transparent text-stone-600 hover:text-stone-900'"
                        class="px-6 py-4 text-sm border-b-2 whitespace-nowrap transition min-h-[48px]">
                    Описание
                </button>
                <button type="button" @click="activeTab = 'specs'"
                        :class="activeTab === 'specs' ? 'border-brand-500 text-brand-600 font-semibold' : 'border-transparent text-stone-600 hover:text-stone-900'"
                        class="px-6 py-4 text-sm border-b-2 whitespace-nowrap transition min-h-[48px]">
                    Характеристики
                </button>
                <button type="button" @click="activeTab = 'reviews'"
                        :class="activeTab === 'reviews' ? 'border-brand-500 text-brand-600 font-semibold' : 'border-transparent text-stone-600 hover:text-stone-900'"
                        class="px-6 py-4 text-sm border-b-2 whitespace-nowrap transition min-h-[48px]">
                    Отзывы ({{ count($reviewsList) }})
                </button>
            </div>

            <div class="p-6 sm:p-8">
                <div x-show="activeTab === 'description'" class="prose prose-stone max-w-3xl text-sm sm:text-base text-stone-700 leading-relaxed">
                    <p>{{ $item->description }}</p>
                </div>

                <div x-show="activeTab === 'specs'" x-cloak class="max-w-2xl">
                    <dl class="divide-y divide-stone-100 text-sm">
                        @if(!empty($item->width_cm))
                            <div class="py-3 flex justify-between gap-4">
                                <dt class="text-stone-500">Габариты (Ш × Г × В)</dt>
                                <dd class="font-medium text-stone-900">{{ $item->width_cm }} × {{ $item->depth_cm }} × {{ $item->height_cm }} см</dd>
                            </div>
                        @endif
                        @if(!empty($item->attributeValues) && count($item->attributeValues))
                            @foreach($item->attributeValues as $attrVal)
                                <div class="py-3 flex justify-between gap-4">
                                    <dt class="text-stone-500">{{ $attrVal->attribute->name ?? 'Характеристика' }}</dt>
                                    <dd class="font-medium text-stone-900">{{ $attrVal->value }}</dd>
                                </div>
                            @endforeach
                        @else
                            <div class="py-3 flex justify-between gap-4">
                                <dt class="text-stone-500">Каркас</dt>
                                <dd class="font-medium text-stone-900">Массив сосны, берёзовая фанера</dd>
                            </div>
                            <div class="py-3 flex justify-between gap-4">
                                <dt class="text-stone-500">Наполнитель</dt>
                                <dd class="font-medium text-stone-900">Высокоэластичный ППУ + независимый пружинный блок</dd>
                            </div>
                            <div class="py-3 flex justify-between gap-4">
                                <dt class="text-stone-500">Гарантия производителя</dt>
                                <dd class="font-medium text-stone-900">24 месяца</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div x-show="activeTab === 'reviews'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <div class="lg:col-span-7 space-y-4">
                        @foreach($reviewsList as $review)
                            <div class="p-4 rounded-xl border border-stone-200/80 space-y-2">
                                <div class="flex items-center justify-between flex-wrap gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-sm text-stone-900">{{ $review->author_name ?? ($review->user->name ?? 'Покупатель') }}</span>
                                        @if(!empty($review->is_verified_purchase))
                                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-xs font-medium">
                                                ✓ Покупатель товара
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-xs text-stone-400">
                                        {{ is_object($review->created_at) ? $review->created_at->format('d.m.Y') : ($review->created_at ?? '30.11.2026') }}
                                    </span>
                                </div>
                                <div class="text-amber-500 text-sm">
                                    {{ str_repeat('★', (int)($review->rating ?? 5)) }}{{ str_repeat('☆', max(0, 5 - (int)($review->rating ?? 5))) }}
                                </div>
                                <p class="text-sm text-stone-700 leading-relaxed">{{ $review->comment }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="lg:col-span-5">
                        <form action="{{ $rReviewsStore }}" method="POST" class="bg-stone-50 rounded-2xl p-5 space-y-4 border border-stone-200/80">
                            @csrf
                            <h3 class="font-bold text-stone-900 text-base">Оставить отзыв</h3>

                            <div>
                                <label class="block text-xs font-medium text-stone-600 mb-1.5">Ваша оценка</label>
                                <select name="rating" class="w-full h-11 px-3 rounded-xl bg-white border border-stone-300 text-sm outline-none focus:border-brand-500">
                                    <option value="5">5 — Отлично</option>
                                    <option value="4">4 — Хорошо</option>
                                    <option value="3">3 — Нормально</option>
                                    <option value="2">2 — Плохо</option>
                                    <option value="1">1 — Ужасно</option>
                                </select>
                            </div>

                            @guest
                                <div>
                                    <label class="block text-xs font-medium text-stone-600 mb-1.5">Ваше имя</label>
                                    <input type="text" name="author_name" required placeholder="Например, Арман"
                                           class="w-full h-11 px-3.5 rounded-xl bg-white border border-stone-300 text-sm outline-none focus:border-brand-500">
                                </div>
                            @endguest

                            <div>
                                <label class="block text-xs font-medium text-stone-600 mb-1.5">Комментарий</label>
                                <textarea name="comment" rows="3" required placeholder="Поделитесь впечатлениями о качестве и доставке..."
                                          class="w-full p-3.5 rounded-xl bg-white border border-stone-300 text-sm outline-none focus:border-brand-500"></textarea>
                            </div>

                            <button type="submit" class="w-full h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                                Отправить отзыв
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <section class="mt-14">
            <h2 class="text-xl sm:text-2xl font-bold text-stone-900 mb-6">Похожие товары</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($similarList as $sim)
                    @php
                        $sUrl = \Illuminate\Support\Facades\Route::has('product.show') ? route('product.show', $sim->slug) : '/product/' . $sim->slug;
                    @endphp
                    <a href="{{ $sUrl }}" class="group bg-white rounded-2xl border border-stone-200/80 overflow-hidden hover:shadow-md transition flex flex-col">
                        <div class="aspect-[4/3] overflow-hidden bg-stone-100">
                            <img src="{{ $sim->main_image ?? 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=600&q=80' }}" alt="{{ $sim->name }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        </div>
                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div class="font-semibold text-sm text-stone-900 group-hover:text-brand-600 transition line-clamp-2">{{ $sim->name }}</div>
                            <div class="mt-3 text-base font-bold text-stone-900">{{ number_format($sim->base_price, 0, '.', ' ') }} ₸</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        <div x-show="lightboxOpen" x-cloak @click.self="lightboxOpen = false" class="fixed inset-0 z-50 bg-stone-950/90 flex items-center justify-center p-4">
            <button @click="lightboxOpen = false" aria-label="Закрыть" class="absolute top-5 right-5 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white text-xl flex items-center justify-center">✕</button>
            <img :src="images[activeImage]" alt="{{ $item->name }}" class="max-h-[88vh] max-w-[92vw] rounded-xl object-contain">
        </div>

        <div class="md:hidden fixed bottom-16 inset-x-0 z-30 bg-white border-t border-stone-200 px-4 py-2.5 flex items-center justify-between gap-3 shadow-md">
            <div>
                <div class="text-xs text-stone-500">Итого</div>
                <div class="text-base font-bold text-stone-900" x-text="formatPrice(totalPrice)"></div>
            </div>
            <template x-if="currentVariant.stock > 0">
                <button type="submit" form="add-to-cart-form" class="px-6 h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm">
                    В корзину
                </button>
            </template>
            <template x-if="currentVariant.stock <= 0">
                <span class="px-4 py-2 rounded-xl bg-stone-100 text-stone-500 text-xs font-medium">Нет в наличии</span>
            </template>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'MebelShop — Мебель для вашего дома в Алматы и Казахстане')

@section('content')
    @php
        $rCatalog = \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index') : '/catalog';

        $demoCategories = [
            ['name' => 'Диваны и кресла', 'slug' => 'sofas', 'img' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=600&q=80'],
            ['name' => 'Кровати и матрасы', 'slug' => 'beds', 'img' => 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?w=600&q=80'],
            ['name' => 'Столы и стулья', 'slug' => 'tables', 'img' => 'https://images.unsplash.com/photo-1530018607912-eff2daa1bac4?w=600&q=80'],
            ['name' => 'Шкафы и гардеробы', 'slug' => 'wardrobes', 'img' => 'https://images.unsplash.com/photo-1595428774223-ef52624120d2?w=600&q=80'],
            ['name' => 'Тумбы и комоды', 'slug' => 'dressers', 'img' => 'https://images.unsplash.com/photo-1532372320572-cda25653a26d?w=600&q=80'],
            ['name' => 'Офисная мебель', 'slug' => 'office', 'img' => 'https://images.unsplash.com/photo-1518455027359-f3f8164ba6bd?w=600&q=80'],
        ];

        $demoRooms = [
            ['name' => 'Гостиная', 'slug' => 'gostinaya', 'desc' => 'Уютные диваны, журнальные столики и стеллажи', 'img' => 'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?w=800&q=80'],
            ['name' => 'Спальня', 'slug' => 'spalnya', 'desc' => 'Кровати с мягким изголовьем, комоды и тумбы', 'img' => 'https://images.unsplash.com/photo-1616594039964-ae9021a400a0?w=800&q=80'],
            ['name' => 'Кухня и столовая', 'slug' => 'kitchen', 'desc' => 'Обеденные группы из массива дерева и велюра', 'img' => 'https://images.unsplash.com/photo-1617806118233-18e1de247200?w=800&q=80'],
            ['name' => 'Домашний офис', 'slug' => 'workspace', 'desc' => 'Эргономичные столы и кресла для продуктивной работы', 'img' => 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=800&q=80'],
        ];

        $demoProducts = collect([
            (object)[
                'id' => 1, 'name' => 'Угловой диван «Сканди» велюр', 'slug' => 'divan-scandi',
                'base_price' => 289990, 'old_price' => 349990, 'rating_avg' => 4.9, 'reviews_count' => 18,
                'main_image' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=600&q=80',
                'hover_image' => 'https://images.unsplash.com/photo-1493663284031-b7e3aefcae8e?w=600&q=80',
                'badge' => 'Хит'
            ],
            (object)[
                'id' => 2, 'name' => 'Двуспальная кровать «Осло» 160×200', 'slug' => 'krovat-oslo',
                'base_price' => 189990, 'old_price' => null, 'rating_avg' => 4.8, 'reviews_count' => 12,
                'main_image' => 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?w=600&q=80',
                'hover_image' => 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?w=600&q=80',
                'badge' => 'Новинка'
            ],
            (object)[
                'id' => 3, 'name' => 'Обеденный стол «Лофт» дуб натуральный', 'slug' => 'stol-loft',
                'base_price' => 114500, 'old_price' => 135000, 'rating_avg' => 4.7, 'reviews_count' => 9,
                'main_image' => 'https://images.unsplash.com/photo-1530018607912-eff2daa1bac4?w=600&q=80',
                'hover_image' => 'https://images.unsplash.com/photo-1577140917170-285929fb55b7?w=600&q=80',
                'badge' => '-15%'
            ],
            (object)[
                'id' => 4, 'name' => 'Кресло для отдыха «Берген» терракота', 'slug' => 'kreslo-bergen',
                'base_price' => 84990, 'old_price' => null, 'rating_avg' => 5.0, 'reviews_count' => 21,
                'main_image' => 'https://images.unsplash.com/photo-1567538096630-e0c55bd6374c?w=600&q=80',
                'hover_image' => 'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=600&q=80',
                'badge' => 'Хит'
            ],
        ]);

        $hits = isset($hitProducts) && $hitProducts->count() ? $hitProducts : $demoProducts;
        $news = isset($newProducts) && $newProducts->count() ? $newProducts : $demoProducts->reverse();
    @endphp

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
        <div x-data="{
                active: 0,
                slides: [
                    {
                        tag: 'Новая коллекция 2026',
                        title: 'Скандинавский уют в каждой детали',
                        desc: 'Скидки до 25% на диваны и кресла из износостойкого велюра. Доставка по Алматы за 24 часа.',
                        btn: 'Смотреть коллекцию',
                        url: '{{ $rCatalog }}',
                        img: 'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?w=1400&q=85'
                    },
                    {
                        tag: 'Бесплатная сборка',
                        title: 'Идеальная спальня под ключ',
                        desc: 'При заказе кровати с матрасом — профессиональная сборка и подъём на этаж в подарок.',
                        btn: 'Выбрать кровать',
                        url: '{{ $rCatalog }}',
                        img: 'https://images.unsplash.com/photo-1616594039964-ae9021a400a0?w=1400&q=85'
                    }
                ],
                next() { this.active = (this.active + 1) % this.slides.length },
                prev() { this.active = (this.active - 1 + this.slides.length) % this.slides.length }
             }"
             x-init="setInterval(() => next(), 6000)"
             class="relative rounded-2xl overflow-hidden bg-stone-900 h-[380px] sm:h-[440px] lg:h-[480px]">

            <template x-for="(slide, idx) in slides" :key="idx">
                <div x-show="active === idx"
                     x-transition:enter="transition ease-out duration-500"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     class="absolute inset-0">
                    <img :src="slide.img" :alt="slide.title" class="w-full h-full object-cover opacity-55">
                    <div class="absolute inset-0 bg-gradient-to-r from-stone-950/85 via-stone-950/50 to-transparent"></div>
                    <div class="relative h-full max-w-2xl px-6 sm:px-12 flex flex-col justify-center text-white">
                        <span class="inline-block w-fit px-3 py-1 rounded-full bg-brand-500/90 text-xs font-semibold uppercase tracking-wider mb-4" x-text="slide.tag"></span>
                        <h1 class="text-2xl sm:text-4xl lg:text-5xl font-bold leading-tight mb-4" x-text="slide.title"></h1>
                        <p class="text-sm sm:text-base text-stone-200 mb-6 leading-relaxed" x-text="slide.desc"></p>
                        <div>
                            <a :href="slide.url" class="inline-flex items-center gap-2 bg-brand-500 hover:bg-brand-600 text-white font-semibold px-6 py-3.5 rounded-xl transition min-h-[44px]">
                                <span x-text="slide.btn"></span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            </template>

            <div class="absolute bottom-5 right-6 flex items-center gap-2">
                <button @click="prev()" aria-label="Предыдущий слайд" class="w-11 h-11 rounded-full bg-white/20 hover:bg-white/30 backdrop-blur text-white flex items-center justify-center transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button @click="next()" aria-label="Следующий слайд" class="w-11 h-11 rounded-full bg-white/20 hover:bg-white/30 backdrop-blur text-white flex items-center justify-center transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-14">
        <div class="flex items-end justify-between mb-6">
            <div>
                <h2 class="text-2xl font-bold text-stone-900">Популярные категории</h2>
                <p class="text-sm text-stone-500 mt-1">Выберите раздел для обустройства вашего интерьера</p>
            </div>
            <a href="{{ $rCatalog }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700 transition">Весь каталог →</a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            @foreach(($categories ?? $demoCategories) as $cat)
                @php
                    $catName = is_array($cat) ? $cat['name'] : $cat->name;
                    $catSlug = is_array($cat) ? $cat['slug'] : $cat->slug;
                    $catImg  = is_array($cat) ? $cat['img']  : ($cat->image ?? 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=600&q=80');
                    $catUrl  = \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index', $catSlug) : '/catalog/' . $catSlug;
                @endphp
                <a href="{{ $catUrl }}" class="group bg-white rounded-2xl border border-stone-200/80 overflow-hidden hover:shadow-md hover:border-brand-500/40 transition flex flex-col">
                    <div class="aspect-square overflow-hidden bg-stone-100">
                        <img src="{{ $catImg }}" alt="{{ $catName }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    </div>
                    <div class="p-3.5 text-center">
                        <h3 class="text-sm font-semibold text-stone-900 group-hover:text-brand-600 transition">{{ $catName }}</h3>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
        <div class="flex items-end justify-between mb-6">
            <div>
                <h2 class="text-2xl font-bold text-stone-900">Хиты продаж</h2>
                <p class="text-sm text-stone-500 mt-1">Модели, которые чаще всего выбирают наши покупатели</p>
            </div>
            <a href="{{ $rCatalog }}?sort=popular" class="text-sm font-semibold text-brand-600 hover:text-brand-700 transition">Смотреть все →</a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($hits as $product)
                @php
                    $pUrl = \Illuminate\Support\Facades\Route::has('product.show') ? route('product.show', $product->slug) : '/product/' . $product->slug;
                    $img1 = $product->main_image ?? 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=600&q=80';
                    $img2 = $product->hover_image ?? (($product->images[1] ?? null)->url ?? $img1);
                @endphp
                <div class="group bg-white rounded-2xl border border-stone-200/80 overflow-hidden hover:shadow-lg transition flex flex-col">
                    <a href="{{ $pUrl }}" class="relative aspect-[4/3] overflow-hidden bg-stone-100 block">
                        <img src="{{ $img1 }}" alt="{{ $product->name }}" loading="lazy" class="w-full h-full object-cover transition-opacity duration-300 group-hover:opacity-0">
                        <img src="{{ $img2 }}" alt="{{ $product->name }}" loading="lazy" class="w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                        @if(!empty($product->old_price) && $product->old_price > $product->base_price)
                            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-red-600 text-white text-xs font-bold">
                                -{{ round((1 - $product->base_price / $product->old_price) * 100) }}%
                            </span>
                        @elseif(!empty($product->badge))
                            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-brand-500 text-white text-xs font-semibold">
                                {{ $product->badge }}
                            </span>
                        @endif
                    </a>

                    <div class="p-4 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-1.5 text-xs text-stone-500 mb-1.5">
                                <span class="text-amber-500 font-bold">★ {{ number_format($product->rating_avg ?? 4.8, 1) }}</span>
                                <span>({{ $product->reviews_count ?? 0 }} отзывов)</span>
                            </div>
                            <a href="{{ $pUrl }}" class="font-semibold text-stone-900 hover:text-brand-600 transition line-clamp-2 leading-snug">
                                {{ $product->name }}
                            </a>
                        </div>

                        <div class="mt-4 pt-3 border-t border-stone-100 flex items-center justify-between gap-2">
                            <div>
                                @if(!empty($product->old_price))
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
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-stone-900">Идеи и коллекции по комнатам</h2>
            <p class="text-sm text-stone-500 mt-1">Готовые сочетания мебели, подобранные дизайнерами</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach(($rooms ?? $demoRooms) as $room)
                @php
                    $rName = is_array($room) ? $room['name'] : $room->name;
                    $rSlug = is_array($room) ? $room['slug'] : $room->slug;
                    $rDesc = is_array($room) ? $room['desc'] : ($room->description ?? 'Подборка мебели для интерьера');
                    $rImg  = is_array($room) ? $room['img']  : ($room->image ?? 'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?w=800&q=80');
                @endphp
                <a href="{{ $rCatalog }}?room={{ $rSlug }}" class="group relative h-64 rounded-2xl overflow-hidden bg-stone-900 block">
                    <img src="{{ $rImg }}" alt="{{ $rName }}" loading="lazy" class="w-full h-full object-cover opacity-75 group-hover:scale-105 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-stone-950/85 via-stone-950/30 to-transparent"></div>
                    <div class="absolute bottom-6 left-6 right-6 text-white">
                        <h3 class="text-xl font-bold mb-1">{{ $rName }}</h3>
                        <p class="text-sm text-stone-200">{{ $rDesc }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
        <div class="flex items-end justify-between mb-6">
            <div>
                <h2 class="text-2xl font-bold text-stone-900">Новинки каталога</h2>
                <p class="text-sm text-stone-500 mt-1">Свежие поступления этого сезона</p>
            </div>
            <a href="{{ $rCatalog }}?sort=newest" class="text-sm font-semibold text-brand-600 hover:text-brand-700 transition">Все новинки →</a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($news as $product)
                @php
                    $pUrl = \Illuminate\Support\Facades\Route::has('product.show') ? route('product.show', $product->slug) : '/product/' . $product->slug;
                    $img1 = $product->main_image ?? 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?w=600&q=80';
                    $img2 = $product->hover_image ?? (($product->images[1] ?? null)->url ?? $img1);
                @endphp
                <div class="group bg-white rounded-2xl border border-stone-200/80 overflow-hidden hover:shadow-lg transition flex flex-col">
                    <a href="{{ $pUrl }}" class="relative aspect-[4/3] overflow-hidden bg-stone-100 block">
                        <img src="{{ $img1 }}" alt="{{ $product->name }}" loading="lazy" class="w-full h-full object-cover transition-opacity duration-300 group-hover:opacity-0">
                        <img src="{{ $img2 }}" alt="{{ $product->name }}" loading="lazy" class="w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold">Новинка</span>
                    </a>

                    <div class="p-4 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-1.5 text-xs text-stone-500 mb-1.5">
                                <span class="text-amber-500 font-bold">★ {{ number_format($product->rating_avg ?? 4.9, 1) }}</span>
                                <span>({{ $product->reviews_count ?? 0 }} отзывов)</span>
                            </div>
                            <a href="{{ $pUrl }}" class="font-semibold text-stone-900 hover:text-brand-600 transition line-clamp-2 leading-snug">
                                {{ $product->name }}
                            </a>
                        </div>

                        <div class="mt-4 pt-3 border-t border-stone-100 flex items-center justify-between gap-2">
                            <div class="text-lg font-bold text-stone-900">{{ number_format($product->base_price, 0, '.', ' ') }} ₸</div>
                            <a href="{{ $pUrl }}" class="inline-flex items-center justify-center px-3.5 h-11 rounded-xl bg-brand-50 text-brand-700 hover:bg-brand-500 hover:text-white font-medium text-sm transition">
                                Выбрать
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
        <div class="bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0 font-bold">24ч</div>
                <div>
                    <h3 class="font-semibold text-stone-900 text-sm">Быстрая доставка</h3>
                    <p class="text-xs text-stone-500 mt-1">По Алматы на следующий день, по РК — от 3 дней</p>
                </div>
            </div>
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0 font-bold">2 г.</div>
                <div>
                    <h3 class="font-semibold text-stone-900 text-sm">Гарантия 24 месяца</h3>
                    <p class="text-xs text-stone-500 mt-1">Официальная гарантия на каркас и фурнитуру</p>
                </div>
            </div>
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0 font-bold">0 ₸</div>
                <div>
                    <h3 class="font-semibold text-stone-900 text-sm">Рассрочка 0-0-12</h3>
                    <p class="text-xs text-stone-500 mt-1">Удобная оплата картой онлайн или при получении</p>
                </div>
            </div>
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0 font-bold">Pro</div>
                <div>
                    <h3 class="font-semibold text-stone-900 text-sm">Сборка в день доставки</h3>
                    <p class="text-xs text-stone-500 mt-1">Аккуратно поднимем на этаж, соберём и уберём упаковку</p>
                </div>
            </div>
        </div>
    </section>
@endsection
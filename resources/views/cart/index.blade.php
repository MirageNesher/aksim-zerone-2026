@extends('layouts.app')

@section('title', 'Корзина — MebelShop')

@section('content')
    @php
        $rCatalog = \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index') : '/catalog';
        $rCheckout = \Illuminate\Support\Facades\Route::has('checkout.index') ? route('checkout.index') : '/checkout';
        $rPromo = \Illuminate\Support\Facades\Route::has('cart.promo') ? route('cart.promo') : '/cart/promo';
        $rCartAdd = \Illuminate\Support\Facades\Route::has('cart.add') ? route('cart.add') : '/cart/add';
        $rFavToggle = \Illuminate\Support\Facades\Route::has('favorites.toggle') ? url('/favorites') : '/favorites/toggle';

        $demoCartItems = collect([
            (object)[
                'id' => 1,
                'quantity' => 1,
                'unit_price' => 289990,
                'services_total' => 12000,
                'services' => collect([(object)['name' => 'Профессиональная сборка', 'price' => 12000]]),
                'variant' => (object)[
                    'id' => 101,
                    'sku' => 'MB-SC-01',
                    'size_label' => '245×160 см',
                    'available_stock' => 5,
                    'color' => (object)['name' => 'Изумрудный'],
                    'material' => (object)['name' => 'Микровелюр'],
                    'product' => (object)[
                        'id' => 1,
                        'name' => 'Угловой диван «Сканди» велюр',
                        'slug' => 'divan-scandi',
                        'main_image' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=400&q=80',
                    ]
                ]
            ],
            (object)[
                'id' => 2,
                'quantity' => 2,
                'unit_price' => 84990,
                'services_total' => 0,
                'services' => collect([]),
                'variant' => (object)[
                    'id' => 104,
                    'sku' => 'MB-BG-01',
                    'size_label' => '78×82 см',
                    'available_stock' => 8,
                    'color' => (object)['name' => 'Терракота'],
                    'material' => (object)['name' => 'Велюр'],
                    'product' => (object)[
                        'id' => 4,
                        'name' => 'Кресло для отдыха «Берген» терракота',
                        'slug' => 'kreslo-bergen',
                        'main_image' => 'https://images.unsplash.com/photo-1567538096630-e0c55bd6374c?w=400&q=80',
                    ]
                ]
            ],
        ]);

        $items = collect($items ?? $cartItems ?? $demoCartItems);

        $calcSubtotal = $subtotal ?? $items->sum(fn($i) => ($i->unit_price ?? $i->variant->price ?? 0) * $i->quantity);
        $calcServices = $services_cost ?? $servicesTotal ?? $items->sum(fn($i) => $i->services_total ?? 0);
        $calcDiscount = $discountAmount ?? 0;
        $calcTotal = $total ?? max(0, $calcSubtotal + $calcServices - $calcDiscount);
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12">

        <h1 class="text-2xl sm:text-3xl font-bold text-stone-900 mb-6">Корзина</h1>

        @if(session('removed_item'))
            @php $removed = session('removed_item'); @endphp
            <div x-data="{ show: true }"
                 x-init="setTimeout(() => show = false, 5000)"
                 x-show="show"
                 x-transition
                 class="mb-6 p-4 rounded-2xl bg-stone-900 text-white flex items-center justify-between gap-4 shadow-md">
                <span class="text-sm">
                    Товар «<strong>{{ $removed['name'] ?? 'Позиция' }}</strong>» удалён из корзины.
                </span>
                <form action="{{ $rCartAdd }}" method="POST">
                    @csrf
                    <input type="hidden" name="variant_id" value="{{ $removed['variant_id'] ?? '' }}">
                    <input type="hidden" name="quantity" value="{{ $removed['qty'] ?? 1 }}">
                    <button type="submit" class="px-4 h-9 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-semibold transition">
                        Вернуть
                    </button>
                </form>
            </div>
        @endif

        @if($items->count() > 0)
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <div class="lg:col-span-8 space-y-4">
                    @foreach($items as $row) @php $isArr = is_array($row); $item = $isArr ? (object)['id' => $row['model']->id, 'quantity' => $row['quantity'], 'unit_price' => $row['unit_price'], 'services_total' => $row['services_total'], 'services' => collect($row['services'])->map(fn($s) => (object)$s), 'variant' => $row['variant'] ?? (object)['product' => $row['product'], 'sku' => $row['product']->sku ?? '', 'available_stock' => $row['available_stock'] ?? 99]] : $row; if ($isArr && empty($item->variant->product)) { $item->variant->product = $row['product']; } @endphp
                        @php
                            $product = $item->variant->product;
                            $pUrl = \Illuminate\Support\Facades\Route::has('product.show') ? route('product.show', $product->slug) : '/product/' . $product->slug;
                            $uUrl = \Illuminate\Support\Facades\Route::has('cart.update') ? route('cart.update', $item->id) : '/cart/' . $item->id;
                            $dUrl = \Illuminate\Support\Facades\Route::has('cart.remove') ? route('cart.remove', $item->id) : '/cart/' . $item->id;
                            $unitPrice = $item->unit_price ?? $item->variant->price ?? 0;
                            $maxStock = $item->variant->available_stock ?? 99;
                        @endphp

                        <div class="bg-white rounded-2xl border border-stone-200/80 p-4 sm:p-5 flex flex-col sm:flex-row gap-4 sm:gap-5">
                            <a href="{{ $pUrl }}" class="w-full sm:w-32 h-32 rounded-xl overflow-hidden bg-stone-100 shrink-0">
                                <img src="{{ $product->main_image ?? 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=400&q=80' }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                            </a>

                            <div class="flex-1 flex flex-col justify-between gap-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <a href="{{ $pUrl }}" class="font-semibold text-stone-900 hover:text-brand-600 transition text-base">
                                            {{ $product->name }}
                                        </a>
                                        <div class="text-xs text-stone-500 mt-1 space-x-2">
                                            <span>Арт: {{ $item->variant->sku ?? 'MB-000' }}</span>
                                            @if(!empty($item->variant->color))
                                                <span>· Цвет: {{ $item->variant->color->name }}</span>
                                            @endif
                                            @if(!empty($item->variant->material))
                                                <span>· {{ $item->variant->material->name }}</span>
                                            @endif
                                            @if(!empty($item->variant->size_label))
                                                <span>· {{ $item->variant->size_label }}</span>
                                            @endif
                                        </div>

                                        @if(!empty($item->services) && count($item->services) > 0)
                                            <div class="mt-2 flex flex-wrap gap-1.5">
                                                @foreach($item->services as $srv)
                                                    <span class="px-2 py-0.5 rounded-md bg-brand-50 text-brand-700 text-xs">
                                                        + {{ $srv->name }} ({{ number_format($srv->price, 0, '.', ' ') }} ₸)
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    <div class="text-right shrink-0">
                                        <div class="text-lg font-bold text-stone-900">
                                            {{ number_format($unitPrice * $item->quantity, 0, '.', ' ') }} ₸
                                        </div>
                                        @if($item->quantity > 1)
                                            <div class="text-xs text-stone-400">
                                                {{ number_format($unitPrice, 0, '.', ' ') }} ₸ / шт.
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center justify-between flex-wrap gap-3 pt-3 border-t border-stone-100">
                                    <div class="flex items-center border border-stone-300 rounded-xl h-10 bg-stone-50">
                                        <form action="{{ $uUrl }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="quantity" value="{{ max(1, $item->quantity - 1) }}">
                                            <button type="submit" {{ $item->quantity <= 1 ? 'disabled' : '' }} class="w-10 h-10 flex items-center justify-center font-bold text-stone-600 hover:text-stone-900 disabled:opacity-40">−</button>
                                        </form>

                                        <span class="w-10 text-center text-sm font-semibold">{{ $item->quantity }}</span>

                                        <form action="{{ $uUrl }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="quantity" value="{{ min($maxStock, $item->quantity + 1) }}">
                                            <button type="submit" {{ $item->quantity >= $maxStock ? 'disabled' : '' }} class="w-10 h-10 flex items-center justify-center font-bold text-stone-600 hover:text-stone-900 disabled:opacity-40">+</button>
                                        </form>
                                    </div>

                                    <div class="flex items-center gap-3">
                                        <form action="{{ $rFavToggle }}/{{ $product->id ?? $item->id ?? 0 }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <button type="submit" class="text-xs text-stone-500 hover:text-brand-600 font-medium transition min-h-[36px] px-2">
                                                В избранное
                                            </button>
                                        </form>

                                        <form action="{{ $dUrl }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-stone-500 hover:text-red-600 font-medium transition min-h-[36px] px-2">
                                                Удалить
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="lg:col-span-4 space-y-4">
                    <form action="{{ $rPromo }}" method="POST" class="bg-white rounded-2xl border border-stone-200/80 p-5 space-y-3">
                        @csrf
                        <label for="promo-code" class="block text-sm font-semibold text-stone-900">Промокод</label>
                        <div class="flex gap-2">
                            <input id="promo-code" type="text" name="code" value="{{ session('promo_code', '') }}" placeholder="Введите промокод"
                                   class="flex-1 h-11 px-3.5 rounded-xl border border-stone-300 text-sm uppercase outline-none focus:border-brand-500">
                            <button type="submit" class="px-4 h-11 rounded-xl bg-stone-900 hover:bg-stone-800 text-white text-sm font-semibold transition">
                                Применить
                            </button>
                        </div>
                    </form>

                    <div class="bg-white rounded-2xl border border-stone-200/80 p-6 space-y-4">
                        <h2 class="text-lg font-bold text-stone-900">Ваш заказ</h2>

                        <div class="space-y-2.5 text-sm border-b border-stone-100 pb-4">
                            <div class="flex justify-between text-stone-600">
                                <span>Товары ({{ $items->sum('quantity') }} шт.)</span>
                                <span class="font-medium text-stone-900">{{ number_format($calcSubtotal, 0, '.', ' ') }} ₸</span>
                            </div>

                            @if($calcServices > 0)
                                <div class="flex justify-between text-stone-600">
                                    <span>Дополнительные услуги</span>
                                    <span class="font-medium text-stone-900">{{ number_format($calcServices, 0, '.', ' ') }} ₸</span>
                                </div>
                            @endif

                            @if($calcDiscount > 0)
                                <div class="flex justify-between text-emerald-600 font-medium">
                                    <span>Скидка по промокоду</span>
                                    <span>− {{ number_format($calcDiscount, 0, '.', ' ') }} ₸</span>
                                </div>
                            @endif
                        </div>

                        <div class="flex items-baseline justify-between">
                            <span class="text-base font-bold text-stone-900">Итого</span>
                            <span class="text-2xl font-bold text-stone-900">{{ number_format($calcTotal, 0, '.', ' ') }} ₸</span>
                        </div>

                        <a href="{{ $rCheckout }}" class="w-full h-12 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm flex items-center justify-center transition shadow-xs">
                            Перейти к оформлению
                        </a>
                    </div>
                </div>
            </div>
        @else
            <div class="bg-white rounded-2xl border border-stone-200/80 p-12 text-center max-w-xl mx-auto">
                <h2 class="text-xl font-bold text-stone-900 mb-2">В корзине пока пусто</h2>
                <p class="text-sm text-stone-500 mb-6">Перейдите в каталог, чтобы подобрать мебель для вашего интерьера.</p>
                <a href="{{ $rCatalog }}" class="inline-flex items-center justify-center px-6 h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                    Перейти в каталог
                </a>
            </div>
        @endif
    </div>
@endsection
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MebelShop — Скандинавская мебель для комфортной жизни')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        display: ['Manrope', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        ivory: '#FAF7F2',
                        beige: '#F2ECE4',
                        sand: '#EFE2D3',
                        charcoal: '#231F1E',
                        brand: {
                            50: '#F7EFEA',
                            100: '#EFE2D3',
                            400: '#A35638',
                            500: '#8C472B',
                            600: '#733820',
                            700: '#5C2C19',
                        },
                        stone: {
                            50: '#FAF7F2',
                            100: '#F2ECE4',
                            200: '#E6DFD5',
                            300: '#D6CCC0',
                            400: '#9C928B',
                            500: '#6E655F',
                            600: '#524A45',
                            700: '#3B3532',
                            800: '#2D2826',
                            900: '#231F1E',
                            950: '#171413',
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="{{ asset('css/figma-theme.css') }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="bg-stone-50 text-stone-900 min-h-screen flex flex-col antialiased pb-16 md:pb-0">
    @php
        $rHome = \Illuminate\Support\Facades\Route::has('home') ? route('home') : '/';
        $rCatalog = \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index') : '/catalog';
        $rFavorites = \Illuminate\Support\Facades\Route::has('favorites.index') ? route('favorites.index') : '/favorites';
        $rCart = \Illuminate\Support\Facades\Route::has('cart.index') ? route('cart.index') : '/cart';
        $rProfile = \Illuminate\Support\Facades\Route::has('profile.index') ? route('profile.index') : '/profile';
        $rLogin = \Illuminate\Support\Facades\Route::has('login') ? route('login') : '/login';
        $rTrack = \Illuminate\Support\Facades\Route::has('orders.track') ? route('orders.track') : '/orders/track';
        $rAbout = \Illuminate\Support\Facades\Route::has('pages.show') ? route('pages.show', 'about') : '/pages/about';
        $rDelivery = \Illuminate\Support\Facades\Route::has('pages.show') ? route('pages.show', 'delivery-and-payment') : '/pages/delivery-and-payment';
        $rWarranty = \Illuminate\Support\Facades\Route::has('pages.show') ? route('pages.show', 'warranty-and-returns') : '/pages/warranty-and-returns';
        $rContacts = \Illuminate\Support\Facades\Route::has('pages.show') ? route('pages.show', 'contacts') : '/pages/contacts';
        $cartBadgeCount = $cartCount ?? (is_array(session('cart')) ? count(session('cart')) : 0);
    @endphp

    <div class="hidden md:block bg-stone-100 border-b border-stone-200 text-xs text-stone-500">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-9 flex items-center justify-between">
            <div class="flex items-center gap-6">
                <span>г. Алматы, пр. Достык, 114</span>
                <span class="text-brand-500 font-medium">Бесплатная доставка от 250 000 ₸</span>
            </div>
            <div class="flex items-center gap-6">
                <a href="tel:+77273554810" class="font-semibold text-stone-900 hover:text-brand-500 transition">+7 (727) 355-48-10</a>
                <span>Ежедневно 09:00–21:00</span>
            </div>
        </div>
    </div>

    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-stone-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 lg:h-20 flex items-center justify-between gap-4">
            <a href="{{ $rHome }}" class="flex items-center gap-2.5 shrink-0">
                <span class="w-9 h-9 rounded-xl bg-brand-500 text-white font-display font-extrabold text-base flex items-center justify-center">M</span>
                <span class="font-display font-bold text-xl text-stone-900 tracking-tight">MebelShop</span>
            </a>

            <nav class="hidden xl:flex items-center gap-6 text-sm font-medium text-stone-900">
                <a href="{{ $rHome }}" class="hover:text-brand-500 transition">Главная</a>
                <a href="{{ $rCatalog }}" class="hover:text-brand-500 transition">Каталог</a>
                <a href="{{ $rCatalog }}?room=gostinaya" class="hover:text-brand-500 transition">Комнаты</a>
                <a href="{{ $rCatalog }}?discount=1" class="hover:text-brand-500 transition">Акции</a>
                <a href="{{ $rAbout }}" class="hover:text-brand-500 transition">О компании</a>
            </nav>

            <form action="{{ $rCatalog }}" method="GET"
                  x-data="{
                      q: @js((string) request('q', '')),
                      open: false,
                      loading: false,
                      items: [],
                      categories: [],
                      async fetchSuggest() {
                          const query = this.q.trim();
                          if (query.length < 2) {
                              this.items = [];
                              this.categories = [];
                              this.open = false;
                              return;
                          }
                          this.loading = true;
                          try {
                              const res = await fetch(`{{ \Illuminate\Support\Facades\Route::has('search.suggest') ? route('search.suggest') : '/search/suggest' }}?q=${encodeURIComponent(query)}`);
                              const data = await res.json();
                              this.items = data.items || [];
                              this.categories = data.categories || [];
                              this.open = true;
                          } catch (e) {
                              this.open = false;
                          } finally {
                              this.loading = false;
                          }
                      }
                  }"
                  @click.outside="open = false"
                  @keydown.escape.window="open = false"
                  class="flex-1 max-w-md relative">
                <div class="relative">
                    <input type="text" name="q" x-model="q"
                           @input.debounce.300ms="fetchSuggest()"
                           @focus="if (q.trim().length >= 2 && (items.length || categories.length)) open = true"
                           autocomplete="off"
                           placeholder="Поиск диванов, столов, кресел..."
                           class="w-full h-11 pl-4 pr-10 rounded-xl bg-stone-50 border border-stone-200 text-sm text-stone-900 placeholder-stone-500 outline-none focus:border-brand-500 focus:bg-white transition">
                    <button type="submit" aria-label="Найти" class="absolute right-1.5 top-1.5 w-8 h-8 rounded-lg text-stone-500 hover:text-brand-500 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </button>
                </div>

                <div x-cloak x-show="open" x-transition.opacity
                     class="absolute left-0 right-0 mt-2 bg-white rounded-2xl border border-stone-200 shadow-xl overflow-hidden z-50">
                    <template x-if="categories.length > 0">
                        <div class="p-2.5 border-b border-stone-100 bg-stone-50/70">
                            <div class="px-2 pb-1 text-[11px] font-semibold uppercase tracking-wider text-stone-400">Категории</div>
                            <div class="flex flex-wrap gap-1.5 px-1">
                                <template x-for="cat in categories" :key="cat.id">
                                    <a :href="cat.url" class="px-2.5 py-1 rounded-lg bg-white border border-stone-200 hover:border-brand-500 text-xs font-medium text-stone-800 hover:text-brand-600 transition" x-text="cat.name"></a>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="items.length > 0">
                        <div class="divide-y divide-stone-100 max-h-80 overflow-y-auto">
                            <template x-for="item in items" :key="item.id">
                                <a :href="item.url" class="flex items-center gap-3 p-3 hover:bg-stone-50 transition">
                                    <img :src="item.image || 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=200&q=80'" :alt="item.name" class="w-12 h-12 rounded-lg object-cover bg-stone-100 shrink-0">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-sm font-medium text-stone-900 truncate" x-text="item.name"></div>
                                        <div class="text-xs text-stone-400" x-text="'Арт: ' + (item.sku || '')"></div>
                                    </div>
                                    <div class="text-sm font-bold text-stone-900 shrink-0" x-text="item.price_formatted"></div>
                                </a>
                            </template>
                        </div>
                    </template>

                    <template x-if="!loading && items.length === 0 && categories.length === 0">
                        <div class="p-4 text-center text-sm text-stone-500">
                            По запросу «<span class="font-medium text-stone-800" x-text="q"></span>» ничего не найдено
                        </div>
                    </template>

                    <div class="p-2.5 bg-stone-50 border-t border-stone-100">
                        <button type="submit" class="w-full py-2 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-semibold transition">
                            Показать все результаты в каталоге
                        </button>
                    </div>
                </div>
            </form>

            <div class="hidden md:flex items-center gap-2.5 shrink-0">
                <a href="{{ $rFavorites }}" aria-label="Избранное" class="w-11 h-11 rounded-xl border border-stone-200 hover:border-brand-500 text-stone-900 hover:text-brand-500 flex items-center justify-center transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                </a>

                <a href="@auth {{ $rProfile }} @else {{ $rLogin }} @endauth" class="inline-flex items-center gap-2 px-4 h-11 rounded-xl border border-stone-200 hover:border-brand-500 text-sm font-medium text-stone-900 hover:text-brand-500 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>@auth Кабинет @else Войти @endauth</span>
                </a>

                <a href="{{ $rCart }}" class="inline-flex items-center gap-2 px-4 h-11 rounded-xl bg-brand-500 hover:bg-brand-400 text-white text-sm font-semibold transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    <span>Корзина</span>
                    @if($cartBadgeCount > 0)
                        <span class="px-1.5 py-0.5 rounded-md bg-white text-brand-500 text-xs font-bold leading-none">{{ $cartBadgeCount }}</span>
                    @endif
                </a>
            </div>
        </div>
    </header>

    @if(session('success') || session('error') || $errors->any())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 space-y-2">
            @if(session('success'))
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-900 text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-900 text-sm">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-white border-t border-stone-200 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            <div class="space-y-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-brand-500 text-white font-display font-extrabold text-sm flex items-center justify-center">M</span>
                    <span class="font-display font-bold text-lg text-stone-900">MebelShop</span>
                </div>
                <p class="text-sm text-stone-500 leading-relaxed">
                    Скандинавская мебель для комфортной жизни. Шоурумы в Алматы и Астане.
                </p>
                <div class="pt-1 space-y-1 text-sm">
                    <a href="tel:+77273554810" class="block font-semibold text-stone-900 hover:text-brand-500">+7 (727) 355-48-10</a>
                    <a href="mailto:info@mebelshop.kz" class="block text-stone-500 hover:text-brand-500">info@mebelshop.kz</a>
                </div>
            </div>

            <div>
                <h4 class="font-display font-bold text-sm text-stone-900 mb-3.5">О компании</h4>
                <ul class="space-y-2.5 text-sm text-stone-500">
                    <li><a href="{{ $rAbout }}" class="hover:text-brand-500 transition">О бренде MebelShop</a></li>
                    <li><a href="{{ $rContacts }}" class="hover:text-brand-500 transition">Шоурумы и контакты</a></li>
                    <li><a href="{{ $rCatalog }}" class="hover:text-brand-500 transition">Материалы и уход</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-display font-bold text-sm text-stone-900 mb-3.5">Покупателям</h4>
                <ul class="space-y-2.5 text-sm text-stone-500">
                    <li><a href="{{ $rDelivery }}" class="hover:text-brand-500 transition">Доставка и оплата</a></li>
                    <li><a href="{{ $rWarranty }}" class="hover:text-brand-500 transition">Гарантия и возврат</a></li>
                    <li><a href="{{ $rTrack }}" class="hover:text-brand-500 transition">Отслеживание заказа</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-display font-bold text-sm text-stone-900 mb-3.5">Поддержка и соцсети</h4>
                <p class="text-sm text-stone-500 mb-3">Служба поддержки клиентов</p>
                <div class="flex flex-wrap gap-2 text-xs font-medium">
                    <span class="px-3 py-1.5 rounded-lg bg-stone-100 text-stone-900">Instagram</span>
                    <span class="px-3 py-1.5 rounded-lg bg-stone-100 text-stone-900">Telegram</span>
                    <span class="px-3 py-1.5 rounded-lg bg-stone-100 text-stone-900">YouTube</span>
                </div>
            </div>
        </div>

        <div class="border-t border-stone-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-stone-500">
                <span>© 2026 MebelShop Казахстан. Все права защищены.</span>
                <span>Цены указаны в тенге (₸)</span>
            </div>
        </div>
    </footer>

    <nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-stone-200 h-16 grid grid-cols-5 text-[11px] font-medium text-stone-500">
        <a href="{{ $rHome }}" class="flex flex-col items-center justify-center gap-1 hover:text-brand-500">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span>Главная</span>
        </a>
        <a href="{{ $rCatalog }}" class="flex flex-col items-center justify-center gap-1 hover:text-brand-500">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
            <span>Каталог</span>
        </a>
        <a href="{{ $rFavorites }}" class="flex flex-col items-center justify-center gap-1 hover:text-brand-500">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
            <span>Избранное</span>
        </a>
        <a href="{{ $rCart }}" class="relative flex flex-col items-center justify-center gap-1 hover:text-brand-500">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            <span>Корзина</span>
            @if($cartBadgeCount > 0)
                <span class="absolute top-1.5 right-4 px-1.5 rounded-full bg-brand-500 text-white text-[10px] font-bold">{{ $cartBadgeCount }}</span>
            @endif
        </a>
        <a href="@auth {{ $rProfile }} @else {{ $rLogin }} @endauth" class="flex flex-col items-center justify-center gap-1 hover:text-brand-500">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            <span>Профиль</span>
        </a>
    </nav>
</body>
</html>
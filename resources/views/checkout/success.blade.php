@extends('layouts.app')

@section('title', 'Заказ оформлен — MebelShop')

@section('content')
    @php
        $rHome = \Illuminate\Support\Facades\Route::has('home') ? route('home') : '/';
        $rCatalog = \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index') : '/catalog';
        $rTrack = \Illuminate\Support\Facades\Route::has('orders.track') ? route('orders.track') : '/track';
        $rProfile = \Illuminate\Support\Facades\Route::has('profile.index') ? route('profile.index') : '/profile';

        $ord = $order ?? (object)[
            'number' => 'MB-2026-000123',
            'status' => 'paid',
            'customer_name' => 'Алихан Нурланов',
            'customer_phone' => '+7 (777) 123-45-67',
            'subtotal' => 289990,
            'services_total' => 12000,
            'delivery_price' => 5000,
            'discount_amount' => 0,
            'total' => 306990,
            'created_at' => now(),
            'items' => collect([
                (object)['product_name' => 'Угловой диван «Сканди» велюр', 'sku' => 'MB-SC-01', 'quantity' => 1, 'unit_price' => 289990, 'line_total' => 301990],
            ])
        ];
    @endphp

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-12">
        <div class="bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-6">

            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl font-bold shrink-0">
                    ✓
                </div>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-stone-900">Спасибо за заказ!</h1>
                    <p class="text-sm text-stone-600 mt-1">
                        Номер вашего заказа: <strong class="text-stone-900 font-mono">{{ ($ord->order_number ?? $ord->number ?? '') ?? 'MB-2026-000123' }}</strong>
                        от {{ is_object($ord->created_at ?? null) ? $ord->created_at->format('d.m.Y') : '30.11.2026' }}.
                    </p>
                </div>
            </div>

            <div class="bg-stone-50 rounded-xl p-4 border border-stone-200/70 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <div class="text-xs text-stone-500">Получатель</div>
                    <div class="font-medium text-stone-900">{{ $ord->customer_name ?? 'Покупатель' }}</div>
                    <div class="text-xs text-stone-600 mt-0.5">{{ $ord->customer_phone ?? '' }}</div>
                </div>
                <div>
                    <div class="text-xs text-stone-500">Статус заказа</div>
                    <div class="font-semibold text-brand-700">{{ $ord->status_label ?? ($ord->status ?? 'Принят') }}</div>
                </div>
            </div>

            @if(!empty($ord->items) && count($ord->items) > 0)
                <div class="divide-y divide-stone-100 border-t border-b border-stone-100 text-sm">
                    @foreach($ord->items as $oItem)
                        <div class="py-3 flex items-center justify-between gap-4">
                            <div>
                                <div class="font-medium text-stone-900">{{ $oItem->product_name ?? ($oItem->variant->product->name ?? 'Товар') }}</div>
                                <div class="text-xs text-stone-500">Кол-во: {{ $oItem->quantity }} шт.</div>
                            </div>
                            <div class="font-semibold text-stone-900 whitespace-nowrap">
                                {{ number_format($oItem->line_total ?? (($oItem->unit_price ?? 0) * $oItem->quantity), 0, '.', ' ') }} ₸
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="space-y-2 text-sm">
                <div class="flex justify-between text-stone-600">
                    <span>Товары</span>
                    <span>{{ number_format($ord->subtotal ?? ($ord->total ?? 0), 0, '.', ' ') }} ₸</span>
                </div>
                @if(($ord->delivery_price ?? 0) > 0)
                    <div class="flex justify-between text-stone-600">
                        <span>Доставка</span>
                        <span>{{ number_format($ord->delivery_price, 0, '.', ' ') }} ₸</span>
                    </div>
                @endif
                @if(($ord->discount_amount ?? 0) > 0)
                    <div class="flex justify-between text-emerald-600">
                        <span>Скидка</span>
                        <span>− {{ number_format($ord->discount_amount, 0, '.', ' ') }} ₸</span>
                    </div>
                @endif
                <div class="flex justify-between text-lg font-bold text-stone-900 pt-2 border-t border-stone-100">
                    <span>Итого</span>
                    <span>{{ number_format($ord->total ?? 0, 0, '.', ' ') }} ₸</span>
                </div>
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ $rTrack }}?order_number={{ urlencode($ord->order_number ?? ($ord->order_number ?? $ord->number ?? '') ?? '') }}" class="inline-flex items-center justify-center px-5 h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-sm font-semibold transition">
                    Отследить заказ
                </a>
                @auth
                    <a href="{{ $rProfile }}" class="inline-flex items-center justify-center px-5 h-11 rounded-xl border border-stone-300 hover:border-brand-500 text-stone-800 text-sm font-medium transition">
                        Мои заказы
                    </a>
                @endauth
                <a href="{{ $rCatalog }}" class="inline-flex items-center justify-center px-5 h-11 rounded-xl border border-stone-200 hover:bg-stone-50 text-stone-600 text-sm font-medium transition">
                    Продолжить покупки
                </a>
            </div>
        </div>
    </div>
@endsection
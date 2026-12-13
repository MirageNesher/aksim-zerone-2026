@extends('layouts.app')

@section('title', 'Отслеживание заказа — MebelShop')

@section('content')
    @php
        $rTrack = \Illuminate\Support\Facades\Route::has('orders.track') ? route('orders.track') : '/track';
    @endphp

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-12 space-y-6">

        <div class="bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8">
            <h1 class="text-2xl sm:text-3xl font-bold text-stone-900 mb-2">Отслеживание заказа</h1>
            <p class="text-sm text-stone-500 mb-6">Введите номер заказа (например, MB-2026-000123) и телефон, указанный при оформлении.</p>

            <form action="{{ $rTrack }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="text" name="number" required value="{{ request('number') }}" placeholder="MB-2026-000123"
                       class="h-11 px-3.5 rounded-xl border border-stone-300 text-sm font-mono outline-none focus:border-brand-500">
                <input type="tel" name="phone" required value="{{ request('phone') }}" placeholder="+7 (777) 123-45-67"
                       class="h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                <button type="submit" class="h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                    Найти заказ
                </button>
            </form>
        </div>

        @if(isset($order) && $order)
            <div class="bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-stone-100 pb-4">
                    <div>
                        <div class="text-xs text-stone-500">Заказ</div>
                        <div class="text-xl font-bold text-stone-900 font-mono">{{ $order->number }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs text-stone-500">Текущий статус</div>
                        <div class="text-sm font-bold text-brand-700 bg-brand-50 px-3 py-1 rounded-lg inline-block mt-0.5">
                            {{ $order->status_label ?? $order->status }}
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-stone-500">Дата оформления:</span>
                        <strong class="text-stone-900 ml-1">
                            {{ is_object($order->created_at ?? null) ? $order->created_at->format('d.m.Y') : '30.11.2026' }}
                        </strong>
                    </div>
                    <div>
                        <span class="text-stone-500">Сумма заказа:</span>
                        <strong class="text-stone-900 ml-1">{{ number_format($order->total ?? 0, 0, '.', ' ') }} ₸</strong>
                    </div>
                    @if(!empty($order->shipment->track_number))
                        <div class="sm:col-span-2">
                            <span class="text-stone-500">Трек-номер доставки:</span>
                            <strong class="text-stone-900 font-mono ml-1">{{ $order->shipment->track_number }}</strong>
                        </div>
                    @endif
                </div>

                @if(!empty($order->statusHistory) && count($order->statusHistory) > 0)
                    <div class="pt-3 border-t border-stone-100">
                        <h2 class="text-sm font-bold text-stone-900 mb-3">История статусов</h2>
                        <div class="space-y-2.5 text-sm">
                            @foreach($order->statusHistory as $hist)
                                <div class="flex items-center justify-between gap-4 p-3 rounded-xl bg-stone-50">
                                    <span class="font-medium text-stone-800">{{ $hist->status_label ?? $hist->status }}</span>
                                    <span class="text-xs text-stone-400">
                                        {{ is_object($hist->created_at ?? null) ? $hist->created_at->format('d.m.Y') : '30.11.2026' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @elseif(request()->filled('number') || request()->filled('phone'))
            <div class="bg-white rounded-2xl border border-stone-200/80 p-8 text-center text-sm text-stone-500">
                Заказ с указанным номером и телефоном не найден. Проверьте введённые данные.
            </div>
        @endif
    </div>
@endsection
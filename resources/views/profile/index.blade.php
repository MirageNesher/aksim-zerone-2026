@extends('layouts.app')

@section('title', 'Личный кабинет — MebelShop')

@section('content')
    @php
        $rProfileUpdate = \Illuminate\Support\Facades\Route::has('profile.update') ? route('profile.update') : '/profile';
        $rAddrStore = \Illuminate\Support\Facades\Route::has('profile.addresses.store') ? route('profile.addresses.store') : '/profile/addresses';
        $rLogout = \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : '/logout';
        $rFavorites = \Illuminate\Support\Facades\Route::has('favorites.index') ? route('favorites.index') : '/favorites';
        $rCatalog = \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index') : '/catalog';

        $currentUser = auth()->user() ?? (object)[
            'name' => 'Алихан Нурланов',
            'email' => 'client@mebelshop.test',
            'phone' => '+7 (777) 123-45-67',
        ];

        $ordersList = isset($orders) ? $orders : collect([
            (object)[
                'id' => 1,
                'number' => 'MB-2026-000123',
                'status' => 'shipped',
                'status_label' => 'Передан в доставку',
                'total' => 306990,
                'created_at' => '30.11.2026',
                'can_be_cancelled' => false,
                'can_be_paid' => false,
                'shipment' => (object)['track_number' => 'FD-KZ-48213977'],
                'items' => collect([
                    (object)['product_name' => 'Угловой диван «Сканди» велюр', 'quantity' => 1, 'unit_price' => 289990],
                ])
            ],
        ]);

        $addressesList = isset($addresses) ? $addresses : collect();

        $citiesList = isset($cities) && count($cities) ? $cities : collect([
            (object)['id' => 1, 'name' => 'Алматы'],
            (object)['id' => 2, 'name' => 'Астана'],
            (object)['id' => 3, 'name' => 'Шымкент'],
            (object)['id' => 4, 'name' => 'Караганда'],
        ]);
    @endphp

    <div x-data="{ tab: '{{ request('tab', 'orders') }}' }" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-stone-200">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-stone-900">Личный кабинет</h1>
                <p class="text-sm text-stone-500 mt-1">{{ $currentUser->name }} · {{ $currentUser->email }}</p>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ $rFavorites }}" class="inline-flex items-center justify-center px-4 h-11 rounded-xl bg-white border border-stone-300 hover:border-brand-500 text-sm font-medium text-stone-800 transition">
                    Избранное
                </a>
                <form action="{{ $rLogout }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 h-11 rounded-xl border border-stone-200 hover:bg-red-50 hover:text-red-600 hover:border-red-200 text-sm font-medium text-stone-600 transition">
                        Выйти
                    </button>
                </form>
            </div>
        </div>

        <div class="flex gap-2 overflow-x-auto py-5">
            <button type="button" @click="tab = 'orders'"
                    :class="tab === 'orders' ? 'bg-brand-500 text-white font-semibold' : 'bg-white text-stone-700 border border-stone-200 hover:border-brand-500'"
                    class="px-5 h-11 rounded-xl text-sm whitespace-nowrap transition">
                Мои заказы ({{ count($ordersList) }})
            </button>
            <button type="button" @click="tab = 'profile'"
                    :class="tab === 'profile' ? 'bg-brand-500 text-white font-semibold' : 'bg-white text-stone-700 border border-stone-200 hover:border-brand-500'"
                    class="px-5 h-11 rounded-xl text-sm whitespace-nowrap transition">
                Личные данные
            </button>
            <button type="button" @click="tab = 'addresses'"
                    :class="tab === 'addresses' ? 'bg-brand-500 text-white font-semibold' : 'bg-white text-stone-700 border border-stone-200 hover:border-brand-500'"
                    class="px-5 h-11 rounded-xl text-sm whitespace-nowrap transition">
                Адреса доставки ({{ count($addressesList) }})
            </button>
        </div>

        <div x-show="tab === 'orders'" class="space-y-4">
            @if($ordersList->count() > 0)
                @foreach($ordersList as $order)
@php
    $stLabels = [
        'pending' => 'Ожидает оплаты',
        'awaiting_payment' => 'Ожидает оплаты',
        'paid' => 'Оплачен',
        'processing' => 'Комплектуется',
        'assembling' => 'Комплектуется',
        'shipped' => 'Передан в доставку',
        'in_transit' => 'В пути',
        'delivered' => 'Доставлен',
        'completed' => 'Завершён',
        'cancelled' => 'Отменён',
    ];
    $ordNum = $order->order_number ?? $order->number ?? ('MB-' . $order->id);
    $trackNum = $order->latestShipment?->tracking_number ?? ($order->shipments?->first()?->tracking_number ?? null);
    $trackHref = route('orders.track', ['order_number' => $ordNum, 'phone' => $order->customer_phone ?? '']);
@endphp

                    @php
                        $rCancel = \Illuminate\Support\Facades\Route::has('orders.cancel') ? route('orders.cancel', $order->id) : '/profile/orders/' . $order->id . '/cancel';
                        $rPay = \Illuminate\Support\Facades\Route::has('orders.pay') ? route('orders.pay', $order->id) : '/profile/orders/' . $order->id . '/pay';
                        $rRepeat = \Illuminate\Support\Facades\Route::has('orders.repeat') ? route('orders.repeat', $order->id) : '/profile/orders/' . $order->id . '/repeat';
                    @endphp

                    <div class="bg-white rounded-2xl border border-stone-200/80 p-5 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-stone-100 pb-4">
                            <div class="flex items-center flex-wrap gap-3">
                                <span class="text-lg font-bold text-stone-900 font-mono">{{ ($order->order_number ?? $order->number ?? ("#" . $order->id)) }}</span>
                                <span class="text-xs text-stone-400">
                                    от {{ is_object($order->created_at ?? null) ? $order->created_at->format('d.m.Y') : ($order->created_at ?? '30.11.2026') }}
                                </span>
                                <span class="px-3 py-1 rounded-lg bg-brand-50 text-brand-700 text-xs font-semibold">
                                    {{ $order->status_label ?? $order->status }}
                                </span>
                            </div>

                            <div class="text-lg font-bold text-stone-900">
                                {{ number_format($order->total ?? 0, 0, '.', ' ') }} ₸
                            </div>
                        </div>

                        @if(!empty($order->latestShipment?->tracking_number))
                            <div class="text-xs text-stone-600 bg-stone-50 px-3.5 py-2 rounded-xl inline-block">
                                Трек-номер доставки: <strong class="font-mono text-stone-900">{{ $order->latestShipment?->tracking_number }}</strong>
                            </div>
                        @endif

                        @if(!empty($order->items) && count($order->items) > 0)
                            <div class="divide-y divide-stone-100 text-sm">
                                @foreach($order->items as $item)
                                    <div class="py-2 flex items-center justify-between gap-4">
                                        <span class="text-stone-800">{{ $item->product_name ?? ($item->variant->product->name ?? 'Товар') }} × {{ $item->quantity }}</span>
                                        <span class="font-medium text-stone-900">{{ number_format(($item->unit_price ?? 0) * $item->quantity, 0, '.', ' ') }} ₸</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-stone-100">
                            @if($order->can_be_paid ?? false)
                                <form action="{{ $rPay }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-4 h-10 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-semibold transition">
                                        Оплатить заказ
                                    </button>
                                </form>
                            @endif

                            @if($order->can_be_cancelled ?? false)
                                <form action="{{ $rCancel }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-4 h-10 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-xs font-semibold transition">
                                        Отменить заказ
                                    </button>
                                </form>
                            
<a href="{{ $trackHref }}" class="inline-flex items-center justify-center rounded-xl bg-[#8B4513] px-4 py-2 text-xs font-medium text-white hover:bg-[#72380F] transition">Отследить заказ</a>@endif

                            <form action="{{ $rRepeat }}" method="POST">
                                @csrf
                                <button type="submit" class="px-4 h-10 rounded-xl border border-stone-300 hover:border-brand-500 text-stone-800 text-xs font-semibold transition">
                                    Повторить заказ
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="bg-white rounded-2xl border border-stone-200/80 p-12 text-center">
                    <h2 class="text-lg font-bold text-stone-900 mb-2">У вас пока нет заказов</h2>
                    <p class="text-sm text-stone-500 mb-6">Оформите первый заказ в нашем каталоге мебели.</p>
                    <a href="{{ $rCatalog }}" class="inline-flex items-center justify-center px-6 h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                        Перейти в каталог
                    </a>
                </div>
            @endif
        </div>

        <div x-show="tab === 'profile'" x-cloak class="max-w-xl">
            <form action="{{ $rProfileUpdate }}" method="POST" class="bg-white rounded-2xl border border-stone-200/80 p-6 space-y-4">
                @csrf
                @method('PATCH')

                <h2 class="text-lg font-bold text-stone-900">Редактирование профиля</h2>

                <div>
                    <label for="prof_name" class="block text-xs font-medium text-stone-600 mb-1.5">Имя и фамилия</label>
                    <input id="prof_name" type="text" name="name" required value="{{ old('name', $currentUser->name) }}"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                </div>

                <div>
                    <label for="prof_phone" class="block text-xs font-medium text-stone-600 mb-1.5">Телефон</label>
                    <input id="prof_phone" type="tel" name="phone" value="{{ old('phone', $currentUser->phone ?? '') }}"
                           placeholder="+7 (777) 123-45-67"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                </div>

                <div>
                    <label for="prof_email" class="block text-xs font-medium text-stone-600 mb-1.5">E-mail</label>
                    <input id="prof_email" type="email" name="email" required value="{{ old('email', $currentUser->email) }}"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                </div>

                <div class="pt-3 border-t border-stone-100 space-y-4">
                    <div class="text-xs font-semibold text-stone-500 uppercase tracking-wider">Смена пароля (необязательно)</div>
                    <div>
                        <label for="prof_pass" class="block text-xs font-medium text-stone-600 mb-1.5">Новый пароль</label>
                        <input id="prof_pass" type="password" name="password" placeholder="Оставьте пустым, если не меняете"
                               class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                    </div>
                    <div>
                        <label for="prof_pass_conf" class="block text-xs font-medium text-stone-600 mb-1.5">Подтверждение нового пароля</label>
                        <input id="prof_pass_conf" type="password" name="password_confirmation"
                               class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                    </div>
                </div>

                <button type="submit" class="h-11 px-6 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                    Сохранить изменения
                </button>
            </form>
        </div>

        <div x-show="tab === 'addresses'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-7 space-y-3">
                @if($addressesList->count() > 0)
                    @foreach($addressesList as $addr)
                        @php
                            $rAddrDel = \Illuminate\Support\Facades\Route::has('profile.addresses.destroy') ? route('profile.addresses.destroy', $addr->id) : '/profile/addresses/' . $addr->id;
                        @endphp
                        <div class="bg-white rounded-2xl border border-stone-200/80 p-5 flex items-center justify-between gap-4">
                            <div>
                                <div class="text-sm font-bold text-stone-900">{{ $addr->label ?? 'Адрес доставки' }}</div>
                                <div class="text-sm text-stone-600 mt-0.5">
                                    {{ $addr->city->name ?? '' }}, {{ $addr->street }} {{ $addr->house }}{{ !empty($addr->apartment) ? ', кв. ' . $addr->apartment : '' }}
                                </div>
                            </div>
                            <form action="{{ $rAddrDel }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3.5 h-10 rounded-xl border border-stone-200 hover:border-red-300 hover:text-red-600 text-xs font-medium text-stone-600 transition">
                                    Удалить
                                </button>
                            </form>
                        </div>
                    @endforeach
                @else
                    <div class="bg-white rounded-2xl border border-stone-200/80 p-8 text-center text-sm text-stone-500">
                        У вас пока нет сохранённых адресов доставки.
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5">
                <form action="{{ $rAddrStore }}" method="POST" class="bg-white rounded-2xl border border-stone-200/80 p-6 space-y-4">
                    @csrf
                    <h2 class="text-lg font-bold text-stone-900">Добавить адрес</h2>

                    <div>
                        <label for="addr_label" class="block text-xs font-medium text-stone-600 mb-1.5">Название (например, Дом или Офис)</label>
                        <input id="addr_label" type="text" name="label" placeholder="Дом"
                               class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                    </div>

                    <div>
                        <label for="addr_city" class="block text-xs font-medium text-stone-600 mb-1.5">Город *</label>
                        <select id="addr_city" name="city_id" class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm bg-white outline-none focus:border-brand-500">
                            @foreach($citiesList as $city)
                                <option value="{{ $city->id }}">{{ $city->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="addr_street" class="block text-xs font-medium text-stone-600 mb-1.5">Улица / микрорайон *</label>
                        <input id="addr_street" type="text" name="street" required placeholder="пр. Абая"
                               class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="addr_house" class="block text-xs font-medium text-stone-600 mb-1.5">Дом *</label>
                            <input id="addr_house" type="text" name="house" required placeholder="109"
                                   class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                        </div>
                        <div>
                            <label for="addr_apt" class="block text-xs font-medium text-stone-600 mb-1.5">Квартира / офис</label>
                            <input id="addr_apt" type="text" name="apartment" placeholder="42"
                                   class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                        </div>
                    </div>

                    <button type="submit" class="w-full h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                        Сохранить адрес
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
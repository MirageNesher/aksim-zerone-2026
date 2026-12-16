@extends('layouts.app')

@section('title', 'Оформление заказа — MebelShop')

@section('content')
    @php
        $rCart = \Illuminate\Support\Facades\Route::has('cart.index') ? route('cart.index') : '/cart';
        $rCheckoutStore = \Illuminate\Support\Facades\Route::has('checkout.store') ? route('checkout.store') : '/checkout';

        $demoItems = collect([
            (object)[
                'quantity' => 1,
                'unit_price' => 289990,
                'services_total' => 12000,
                'variant' => (object)[
                    'sku' => 'MB-SC-01',
                    'size_label' => '245×160 см',
                    'color' => (object)['name' => 'Изумрудный'],
                    'product' => (object)['name' => 'Угловой диван «Сканди» велюр']
                ]
            ],
            (object)[
                'quantity' => 2,
                'unit_price' => 84990,
                'services_total' => 0,
                'variant' => (object)[
                    'sku' => 'MB-BG-01',
                    'size_label' => '78×82 см',
                    'color' => (object)['name' => 'Терракота'],
                    'product' => (object)['name' => 'Кресло для отдыха «Берген» терракота']
                ]
            ],
        ]);

        $items = isset($cartItems) ? $cartItems : $demoItems;
        $calcSubtotal = $subtotal ?? $items->sum(fn($i) => ($i->unit_price ?? $i->variant->price ?? 0) * $i->quantity);
        $calcServices = $services_cost ?? $servicesTotal ?? $items->sum(fn($i) => $i->services_total ?? 0);
        $calcDiscount = $discountAmount ?? 0;
        $calcDelivery = $deliveryPrice ?? 5000;
        $calcTotal = $total ?? max(0, $calcSubtotal + $calcServices + $calcDelivery - $calcDiscount);

        $citiesList = isset($cities) && count($cities) ? $cities : collect([
            (object)['id' => 1, 'name' => 'Алматы', 'delivery_price' => 5000],
            (object)['id' => 2, 'name' => 'Астана', 'delivery_price' => 14000],
            (object)['id' => 3, 'name' => 'Шымкент', 'delivery_price' => 12000],
            (object)['id' => 4, 'name' => 'Караганда', 'delivery_price' => 13500],
        ]);

        $savedAddresses = (auth()->check() && isset($addresses)) ? $addresses : collect();
    @endphp

    <script>
        window.__checkoutConfig = {
            subtotal: {{ (float) $calcSubtotal }},
            servicesTotal: {{ (float) $calcServices }},
            discountAmount: {{ (float) $calcDiscount }},
            initialDelivery: {{ (float) $calcDelivery }},
            cities: @json($citiesList->mapWithKeys(fn($c) => [$c->id => (float)($c->delivery_price ?? 5000)])->toArray())
        };
    </script>

    <div x-data="{
            deliveryType: '{{ old('delivery_type', 'courier') }}',
            cityId: '{{ old('city_id', $citiesList->first()->id ?? 1) }}',
            paymentMethod: '{{ old('payment_method', 'card_online') }}',
            subtotal: window.__checkoutConfig.subtotal,
            servicesTotal: window.__checkoutConfig.servicesTotal,
            discountAmount: window.__checkoutConfig.discountAmount,
            citiesPrices: window.__checkoutConfig.cities,
            get currentDelivery() {
                if (this.deliveryType === 'pickup') return 0;
                const price = this.citiesPrices[this.cityId] !== undefined ? Number(this.citiesPrices[this.cityId]) : window.__checkoutConfig.initialDelivery;
                return this.subtotal >= 200000 && String(this.cityId) === '1' ? 0 : price;
            },
            get grandTotal() {
                return Math.max(0, this.subtotal + this.servicesTotal + this.currentDelivery - this.discountAmount);
            },
            formatPrice(val) {
                return Math.round(val).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₸';
            },
            applySavedAddress(el) {
                const opt = el.options[el.selectedIndex];
                if (!opt || !opt.dataset.cityId) return;
                this.cityId = opt.dataset.cityId;
                if (this.$refs.streetInput) this.$refs.streetInput.value = opt.dataset.street || '';
                if (this.$refs.houseInput) this.$refs.houseInput.value = opt.dataset.house || '';
                if (this.$refs.aptInput) this.$refs.aptInput.value = opt.dataset.apartment || '';
            }
         }"
         class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12">

        <div class="flex items-center justify-between gap-4 mb-6">
            <h1 class="text-2xl sm:text-3xl font-bold text-stone-900">Оформление заказа</h1>
            <a href="{{ $rCart }}" class="text-sm font-medium text-brand-600 hover:text-brand-700 transition">← Вернуться в корзину</a>
        </div>

        @if($errors->any())
<div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
    <p class="font-semibold mb-1">????????? ???? ?????:</p>
    <ul class="list-disc pl-5 space-y-1">
        @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
    </ul>
</div>
@endif
<form action="{{ $rCheckoutStore }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            @csrf

            <div class="lg:col-span-8 space-y-6">

                <section class="bg-white rounded-2xl border border-stone-200/80 p-6 space-y-4">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-full bg-brand-500 text-white text-xs font-bold flex items-center justify-center">1</span>
                        <h2 class="text-lg font-bold text-stone-900">Контактные данные</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="customer_name" class="block text-xs font-medium text-stone-600 mb-1.5">Имя и фамилия *</label>
                            <input id="customer_name" type="text" name="customer_name" required
                                   value="{{ old('customer_name', auth()->user()->name ?? '') }}"
                                   placeholder="Алихан Нурланов"
                                   class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                        </div>

                        <div>
                            <label for="customer_phone" class="block text-xs font-medium text-stone-600 mb-1.5">Телефон *</label>
                            <input id="customer_phone" type="tel" name="customer_phone" required
                                   value="{{ old('customer_phone', auth()->user()->phone ?? '') }}"
                                   placeholder="+7 (777) 123-45-67"
                                   class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="customer_email" class="block text-xs font-medium text-stone-600 mb-1.5">E-mail (для чека и уведомлений) *</label>
                            <input id="customer_email" type="email" name="customer_email" required
                                   value="{{ old('customer_email', auth()->user()->email ?? '') }}"
                                   placeholder="client@mebelshop.test"
                                   class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                        </div>
                    </div>
                </section>

                <section class="bg-white rounded-2xl border border-stone-200/80 p-6 space-y-4">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-full bg-brand-500 text-white text-xs font-bold flex items-center justify-center">2</span>
                        <h2 class="text-lg font-bold text-stone-900">Способ получения и адрес</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition min-h-[52px]"
                               :class="deliveryType === 'courier' ? 'border-brand-500 bg-brand-50/50' : 'border-stone-200 hover:border-stone-300'">
                            <input type="radio" name="delivery_method" value="courier" x-model="deliveryType" class="mt-1 text-brand-500 focus:ring-brand-500">
                            <div>
                                <div class="text-sm font-semibold text-stone-900">Доставка курьером</div>
                                <div class="text-xs text-stone-500">По городу и регионам РК</div>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition min-h-[52px]"
                               :class="deliveryType === 'pickup' ? 'border-brand-500 bg-brand-50/50' : 'border-stone-200 hover:border-stone-300'">
                            <input type="radio" name="delivery_method" value="pickup" x-model="deliveryType" class="mt-1 text-brand-500 focus:ring-brand-500">
                            <div>
                                <div class="text-sm font-semibold text-stone-900">Самовывоз со склада</div>
                                <div class="text-xs text-stone-500">Бесплатно · г. Алматы, пр. Абая 109</div>
                            </div>
                        </label>
                    </div>

                    @if($savedAddresses->count() > 0)
                        <div>
                            <label class="block text-xs font-medium text-stone-600 mb-1.5">Подставить сохранённый адрес</label>
                            <select @change="applySavedAddress($event.target)" class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm bg-white outline-none focus:border-brand-500">
                                <option value="">Выберите из сохранённых...</option>
                                @foreach($savedAddresses as $addr)
                                    <option value="{{ $addr->id }}"
                                            data-city-id="{{ $addr->city_id ?? 1 }}"
                                            data-street="{{ $addr->street ?? '' }}"
                                            data-house="{{ $addr->house ?? '' }}"
                                            data-apartment="{{ $addr->apartment ?? '' }}">
                                        {{ $addr->label ?? 'Адрес' }}: {{ $addr->city->name ?? '' }}, {{ $addr->street ?? '' }} {{ $addr->house ?? '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div x-show="deliveryType === 'courier'" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div>
                            <label for="city_id" class="block text-xs font-medium text-stone-600 mb-1.5">Город *</label>
                            <select id="city_id" name="city_id" x-model="cityId" class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm bg-white outline-none focus:border-brand-500">
                                @foreach($citiesList as $city)
                                    <option value="{{ $city->id }}">{{ $city->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="street" class="block text-xs font-medium text-stone-600 mb-1.5">Улица / микрорайон *</label>
                            <input x-ref="streetInput" id="street" type="text" name="street"
                                   :required="deliveryType === 'courier'"
                                   value="{{ old('street') }}"
                                   placeholder="пр. Абая"
                                   class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                        </div>

                        <div>
                            <label for="house" class="block text-xs font-medium text-stone-600 mb-1.5">Дом *</label>
                            <input x-ref="houseInput" id="house" type="text" name="building"
                                   :required="deliveryType === 'courier'"
                                   value="{{ old('building', old('house')) }}"
                                   placeholder="109"
                                   class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                        </div>

                        <div>
                            <label for="apartment" class="block text-xs font-medium text-stone-600 mb-1.5">Квартира / офис</label>
                            <input x-ref="aptInput" id="apartment" type="text" name="apartment"
                                   value="{{ old('apartment') }}"
                                   placeholder="42"
                                   class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                        </div>
                    </div>

                    <div class="pt-2">
                        <label for="comment" class="block text-xs font-medium text-stone-600 mb-1.5">Комментарий к заказу</label>
                        <textarea id="comment" name="delivery_comment" rows="2" placeholder="Код домофона, удобное время звонка..."
                                  class="w-full p-3 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">{{ old('delivery_comment', old('comment')) }}</textarea>
                    </div>
                </section>

                <section class="bg-white rounded-2xl border border-stone-200/80 p-6 space-y-4">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-full bg-brand-500 text-white text-xs font-bold flex items-center justify-center">3</span>
                        <h2 class="text-lg font-bold text-stone-900">Способ оплаты</h2>
                    </div>

                    <div class="space-y-3">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition min-h-[52px]"
                               :class="paymentMethod === 'card_online' ? 'border-brand-500 bg-brand-50/50' : 'border-stone-200 hover:border-stone-300'">
                            <input type="radio" name="payment_method" value="online" x-model="paymentMethod" class="mt-1 text-brand-500 focus:ring-brand-500">
                            <div>
                                <div class="text-sm font-semibold text-stone-900">Банковской картой онлайн (FakePay)</div>
                                <div class="text-xs text-stone-500">Моментальное подтверждение оплаты после перехода на шлюз</div>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition min-h-[52px]"
                               :class="paymentMethod === 'installment' ? 'border-brand-500 bg-brand-50/50' : 'border-stone-200 hover:border-stone-300'">
                            <input type="radio" name="payment_method" value="online" x-model="paymentMethod" class="mt-1 text-brand-500 focus:ring-brand-500">
                            <div>
                                <div class="text-sm font-semibold text-stone-900">Рассрочка 0-0-12</div>
                                <div class="text-xs text-stone-500">Без переплаты на 12 месяцев</div>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition min-h-[52px]"
                               :class="paymentMethod === 'cash_on_delivery' ? 'border-brand-500 bg-brand-50/50' : 'border-stone-200 hover:border-stone-300'">
                            <input type="radio" name="payment_method" value="cash_on_delivery" x-model="paymentMethod" class="mt-1 text-brand-500 focus:ring-brand-500">
                            <div>
                                <div class="text-sm font-semibold text-stone-900">Оплата при получении</div>
                                <div class="text-xs text-stone-500">Наличными или картой курьеру после проверки мебели</div>
                            </div>
                        </label>
                    </div>
                </section>
            </div>

            <div class="lg:col-span-4 bg-white rounded-2xl border border-stone-200/80 p-6 space-y-4">
                <h2 class="text-lg font-bold text-stone-900">Состав заказа</h2>

                <div class="divide-y divide-stone-100 text-sm max-h-64 overflow-y-auto pr-1">
                    @foreach($items as $item)
                        @php
                            $uPrice = $item->unit_price ?? $item->variant->price ?? 0;
                            $sPrice = $item->services_total ?? 0;
                        @endphp
                        <div class="py-2.5 flex items-start justify-between gap-3">
                            <div>
                                <div class="font-medium text-stone-900">{{ $item->variant->product->name }}</div>
                                <div class="text-xs text-stone-500">{{ $item->quantity }} шт. × {{ number_format($uPrice, 0, '.', ' ') }} ₸</div>
                                @if($sPrice > 0)
                                    <div class="text-xs text-brand-700">+ допуслуги: {{ number_format($sPrice, 0, '.', ' ') }} ₸</div>
                                @endif
                            </div>
                            <div class="font-semibold text-stone-900 whitespace-nowrap">
                                {{ number_format(($uPrice * $item->quantity) + $sPrice, 0, '.', ' ') }} ₸
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="space-y-2 text-sm border-t border-stone-100 pt-4">
                    <div class="flex justify-between text-stone-600">
                        <span>Товары</span>
                        <span class="font-medium text-stone-900" x-text="formatPrice(subtotal)"></span>
                    </div>

                    <div x-show="servicesTotal > 0" class="flex justify-between text-stone-600">
                        <span>Дополнительные услуги</span>
                        <span class="font-medium text-stone-900" x-text="formatPrice(servicesTotal)"></span>
                    </div>

                    <div class="flex justify-between text-stone-600">
                        <span>Доставка</span>
                        <span class="font-medium text-stone-900" x-text="currentDelivery === 0 ? 'Бесплатно' : formatPrice(currentDelivery)"></span>
                    </div>

                    <div x-show="discountAmount > 0" class="flex justify-between text-emerald-600 font-medium">
                        <span>Скидка по промокоду</span>
                        <span x-text="'− ' + formatPrice(discountAmount)"></span>
                    </div>
                </div>

                <div class="flex items-baseline justify-between border-t border-stone-200 pt-4">
                    <span class="text-base font-bold text-stone-900">К оплате</span>
                    <span class="text-2xl font-bold text-stone-900" x-text="formatPrice(grandTotal)"></span>
                </div>

                <button type="submit" class="w-full h-12 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition shadow-xs">
                    Подтвердить заказ
                </button>
            </div>
        </form>
    </div>
@endsection
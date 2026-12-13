@extends('layouts.app')

@section('title', 'Оплата заказа — FakePay · MebelShop')

@section('content')
    @php
        $payId = $payment->id ?? 1;
        $rProcess = \Illuminate\Support\Facades\Route::has('fakepay.process') ? route('fakepay.process', $payId) : '/fake-pay/' . $payId;
        $orderNumber = $order->number ?? ($payment->order->number ?? 'MB-2026-000123');
        $payAmount = $payment->amount ?? ($order->total ?? 306990);
    @endphp

    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-12">
        <div class="bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-6 shadow-xs">

            <div class="flex items-center justify-between border-b border-stone-100 pb-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-600">FakePay Gateway</span>
                    <h1 class="text-xl sm:text-2xl font-bold text-stone-900 mt-0.5">Оплата заказа № {{ $orderNumber }}</h1>
                </div>
                <div class="text-right">
                    <div class="text-xs text-stone-500">Сумма к оплате</div>
                    <div class="text-xl font-bold text-stone-900">{{ number_format($payAmount, 0, '.', ' ') }} ₸</div>
                </div>
            </div>

            <form action="{{ $rProcess }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="card_number" class="block text-xs font-medium text-stone-600 mb-1.5">Номер карты</label>
                    <input id="card_number" type="text" name="card_number" required
                           value="{{ old('card_number', '4242 4242 4242 4242') }}"
                           placeholder="4242 4242 4242 4242"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm font-mono outline-none focus:border-brand-500">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="card_expiry" class="block text-xs font-medium text-stone-600 mb-1.5">Срок действия</label>
                        <input id="card_expiry" type="text" name="card_expiry" required
                               value="{{ old('card_expiry', '12/28') }}"
                               placeholder="MM/YY"
                               class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm font-mono outline-none focus:border-brand-500">
                    </div>

                    <div>
                        <label for="card_cvv" class="block text-xs font-medium text-stone-600 mb-1.5">CVV / CVC</label>
                        <input id="card_cvv" type="text" name="card_cvv" required
                               value="{{ old('card_cvv', '123') }}"
                               placeholder="123"
                               class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm font-mono outline-none focus:border-brand-500">
                    </div>
                </div>

                <div>
                    <label for="otp_code" class="block text-xs font-medium text-stone-600 mb-1.5">Код подтверждения 3DS</label>
                    <input id="otp_code" type="text" name="otp_code" required
                           value="{{ old('otp_code', '1234') }}"
                           placeholder="1234"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm font-mono outline-none focus:border-brand-500">
                </div>

                <button type="submit" class="w-full h-12 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                    Оплатить {{ number_format($payAmount, 0, '.', ' ') }} ₸
                </button>
            </form>

            <div class="bg-stone-50 rounded-xl p-4 border border-stone-200/80 text-xs text-stone-600 space-y-2">
                <div class="font-semibold text-stone-800">Тестовые карты и данные для проверки:</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 font-mono">
                    <div><span class="text-stone-900 font-bold">4242 4242 4242 4242</span> — успех</div>
                    <div><span class="text-stone-900 font-bold">4000 0000 0000 0002</span> — отказ банка</div>
                    <div><span class="text-stone-900 font-bold">4000 0000 0000 9995</span> — мало средств</div>
                    <div>Код 3DS: <span class="text-stone-900 font-bold">1234</span></div>
                </div>
            </div>
        </div>
    </div>
@endsection
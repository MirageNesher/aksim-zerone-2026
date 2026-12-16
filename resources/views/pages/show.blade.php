@extends('layouts.app')

@php
    $currentSlug = $page->slug ?? (request()->route('slug') ?? 'about');

    $fallbackPages = [
        'about' => [
            'title' => 'О компании MebelShop',
            'content' => '<p><strong>MebelShop</strong> — современный интернет-магазин мебели для дома и офиса в Алматы и по всему Казахстану. Мы отбираем модели с продуманной эргономикой, надёжными каркасами из массива и износостойкими тканями.</p><p>В нашем шоу-руме на пр. Абая 109 представлены популярные диваны, кровати и обеденные группы, где вы можете лично оценить качество материалов и комфортность посадки.</p>'
        ],
        'delivery' => [
            'title' => 'Доставка и оплата',
            'content' => '<p><strong>Доставка по Алматы:</strong> 5 000 ₸, при заказе от 200 000 ₸ — бесплатно. Доставляем на следующий день после подтверждения заказа.</p><p><strong>Доставка по регионам РК:</strong> в Астану, Шымкент, Караганду и другие города — от 3 до 5 рабочих дней транспортной компанией.</p><p><strong>Дополнительные услуги:</strong> подъём на этаж (при отсутствии грузового лифта), профессиональная сборка в день доставки и вывоз старой мебели.</p><p><strong>Способы оплаты:</strong> банковской картой онлайн (FakePay), рассрочка 0-0-12 или оплата при получении после осмотра товара.</p>'
        ],
        'warranty' => [
            'title' => 'Гарантия и возврат',
            'content' => '<p>На всю корпусную и мягкую мебель действует официальная гарантия производителя <strong>24 месяца</strong> с даты передачи заказа покупателю.</p><p>Вы можете обменять или вернуть товар надлежащего качества в течение <strong>14 календарных дней</strong> при сохранении товарного вида, фабричной упаковки и документа о покупке.</p>'
        ],
        'contacts' => [
            'title' => 'Контакты и шоу-рум',
            'content' => '<p><strong>Адрес шоу-рума и склада самовывоза:</strong> г. Алматы, пр. Абая 109.</p><p><strong>График работы:</strong> ежедневно с 10:00 до 20:00 без выходных.</p><p><strong>Телефон:</strong> +7 (727) 312-34-56</p><p><strong>Электронная почта:</strong> info@mebelshop.test</p>'
        ],
    ];

    $resolvedTitle = $page->title ?? ($fallbackPages[$currentSlug]['title'] ?? 'Информация');
    $resolvedContent = $page->content ?? ($fallbackPages[$currentSlug]['content'] ?? '');
    $rHome = \Illuminate\Support\Facades\Route::has('home') ? route('home') : '/';
@endphp

@section('title', $resolvedTitle . ' — MebelShop')

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12">
        <nav aria-label="Хлебные крошки" class="flex items-center gap-2 text-xs sm:text-sm text-stone-500 mb-6">
            <a href="{{ $rHome }}" class="hover:text-brand-600 transition">Главная</a>
            <span>/</span>
            <span class="text-stone-900 font-medium">{{ $resolvedTitle }}</span>
        </nav>

        <div class="bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-10 space-y-6">
            <h1 class="text-2xl sm:text-3xl font-bold text-stone-900">{{ $resolvedTitle }}</h1>

            <div class="space-y-4 text-sm sm:text-base text-stone-700 leading-relaxed">
                {!! $resolvedContent !!}
            </div>

            <div class="pt-6 border-t border-stone-100 flex flex-wrap gap-3 text-xs sm:text-sm">
                <a href="{{ \Illuminate\Support\Facades\Route::has('pages.show') ? route('pages.show', 'about') : '/pages/about' }}" class="px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-brand-50 text-stone-700 hover:text-brand-700 transition">О компании</a>
                <a href="{{ \Illuminate\Support\Facades\Route::has('pages.show') ? route('pages.show', 'delivery-and-payment') : '/pages/delivery-and-payment' }}" class="px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-brand-50 text-stone-700 hover:text-brand-700 transition">Доставка и оплата</a>
                <a href="{{ \Illuminate\Support\Facades\Route::has('pages.show') ? route('pages.show', 'warranty-and-returns') : '/pages/warranty-and-returns' }}" class="px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-brand-50 text-stone-700 hover:text-brand-700 transition">Гарантия и возврат</a>
                <a href="{{ \Illuminate\Support\Facades\Route::has('pages.show') ? route('pages.show', 'contacts') : '/pages/contacts' }}" class="px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-brand-50 text-stone-700 hover:text-brand-700 transition">Контакты</a>
            </div>
        </div>
    </div>
@endsection
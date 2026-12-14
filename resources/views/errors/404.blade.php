@extends('layouts.app')

@section('title', 'Страница не найдена (404) — MebelShop')

@section('content')
    @php
        $rHome = \Illuminate\Support\Facades\Route::has('home') ? route('home') : '/';
        $rCatalog = \Illuminate\Support\Facades\Route::has('catalog.index') ? route('catalog.index') : '/catalog';
    @endphp

    <div class="max-w-xl mx-auto px-4 sm:px-6 pt-14 pb-16 text-center">
        <div class="bg-white rounded-2xl border border-stone-200/80 p-8 sm:p-12 space-y-5">
            <div class="text-5xl font-bold text-brand-500">404</div>
            <h1 class="text-2xl font-bold text-stone-900">Страница не найдена</h1>
            <p class="text-sm text-stone-500 leading-relaxed">
                Возможно, товар был снят с продажи или ссылка устарела. Перейдите в каталог, чтобы подобрать актуальные модели мебели.
            </p>
            <div class="flex flex-wrap justify-center gap-3 pt-2">
                <a href="{{ $rCatalog }}" class="inline-flex items-center justify-center px-6 h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                    Перейти в каталог
                </a>
                <a href="{{ $rHome }}" class="inline-flex items-center justify-center px-6 h-11 rounded-xl border border-stone-300 hover:border-brand-500 text-stone-800 font-medium text-sm transition">
                    На главную
                </a>
            </div>
        </div>
    </div>
@endsection
@extends('layouts.app')

@section('title', 'Восстановление пароля — MebelShop')

@section('content')
    @php
        $rPasswordEmail = \Illuminate\Support\Facades\Route::has('password.email') ? route('password.email') : '/forgot-password';
        $rLogin = \Illuminate\Support\Facades\Route::has('login') ? route('login') : '/login';
    @endphp

    <div class="max-w-md mx-auto px-4 sm:px-6 pt-10 pb-12">
        <div class="bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-stone-900">Восстановление пароля</h1>
                <p class="text-sm text-stone-500 mt-1">Укажите e-mail, привязанный к аккаунту — мы отправим ссылку для сброса пароля.</p>
            </div>

            <form action="{{ $rPasswordEmail }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-medium text-stone-600 mb-1.5">E-mail</label>
                    <input id="email" type="email" name="email" required autofocus
                           value="{{ old('email') }}"
                           placeholder="client@mebelshop.test"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                </div>

                <button type="submit" class="w-full h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                    Отправить ссылку
                </button>
            </form>

            <div class="pt-4 border-t border-stone-100 text-center text-sm">
                <a href="{{ $rLogin }}" class="text-stone-600 hover:text-brand-600 font-medium">← Вернуться ко входу</a>
            </div>
        </div>
    </div>
@endsection
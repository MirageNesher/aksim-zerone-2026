@extends('layouts.app')

@section('title', 'Вход в аккаунт — MebelShop')

@section('content')
    @php
        $rLoginStore = \Illuminate\Support\Facades\Route::has('login.store') ? route('login.store') : '/login';
        $rRegister = \Illuminate\Support\Facades\Route::has('register') ? route('register') : '/register';
        $rForgot = \Illuminate\Support\Facades\Route::has('password.request') ? route('password.request') : '/forgot-password';
    @endphp

    <div class="max-w-md mx-auto px-4 sm:px-6 pt-10 pb-12">
        <div class="bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-stone-900">Вход в личный кабинет</h1>
                <p class="text-sm text-stone-500 mt-1">Управляйте заказами, избранным и адресами доставки</p>
            </div>

            <form action="{{ $rLoginStore }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-medium text-stone-600 mb-1.5">E-mail</label>
                    <input id="email" type="email" name="email" required autofocus
                           value="{{ old('email') }}"
                           placeholder="client@mebelshop.test"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-medium text-stone-600">Пароль</label>
                        <a href="{{ $rForgot }}" class="text-xs text-brand-600 hover:text-brand-700 font-medium">Забыли пароль?</a>
                    </div>
                    <input id="password" type="password" name="password" required
                           placeholder="••••••••"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                </div>

                <label class="flex items-center gap-2 text-sm text-stone-600 cursor-pointer min-h-[36px]">
                    <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded border-stone-300 text-brand-500 focus:ring-brand-500">
                    <span>Запомнить меня</span>
                </label>

                <button type="submit" class="w-full h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                    Войти
                </button>
            </form>

            <div class="pt-4 border-t border-stone-100 text-center text-sm text-stone-600">
                Нет аккаунта?
                <a href="{{ $rRegister }}" class="text-brand-600 hover:text-brand-700 font-semibold ml-1">Зарегистрироваться</a>
            </div>
        </div>
    </div>
@endsection
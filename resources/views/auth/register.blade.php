@extends('layouts.app')

@section('title', 'Регистрация — MebelShop')

@section('content')
    @php
        $rRegisterStore = \Illuminate\Support\Facades\Route::has('register.store') ? route('register.store') : '/register';
        $rLogin = \Illuminate\Support\Facades\Route::has('login') ? route('login') : '/login';
    @endphp

    <div class="max-w-md mx-auto px-4 sm:px-6 pt-10 pb-12">
        <div class="bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-stone-900">Регистрация</h1>
                <p class="text-sm text-stone-500 mt-1">Создайте аккаунт для отслеживания заказов и сохранения избранного</p>
            </div>

            <form action="{{ $rRegisterStore }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-xs font-medium text-stone-600 mb-1.5">Имя и фамилия *</label>
                    <input id="name" type="text" name="name" required autofocus
                           value="{{ old('name') }}"
                           placeholder="Алихан Нурланов"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                </div>

                <div>
                    <label for="email" class="block text-xs font-medium text-stone-600 mb-1.5">E-mail *</label>
                    <input id="email" type="email" name="email" required
                           value="{{ old('email') }}"
                           placeholder="user@mebelshop.test"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-medium text-stone-600 mb-1.5">Телефон *</label>
                    <input id="phone" type="tel" name="phone" required
                           value="{{ old('phone') }}"
                           placeholder="+7 (777) 123-45-67"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-stone-600 mb-1.5">Пароль (минимум 8 символов) *</label>
                    <input id="password" type="password" name="password" required
                           placeholder="••••••••"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-medium text-stone-600 mb-1.5">Подтверждение пароля *</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required
                           placeholder="••••••••"
                           class="w-full h-11 px-3.5 rounded-xl border border-stone-300 text-sm outline-none focus:border-brand-500">
                </div>

                <button type="submit" class="w-full h-11 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-semibold text-sm transition">
                    Создать аккаунт
                </button>
            </form>

            <div class="pt-4 border-t border-stone-100 text-center text-sm text-stone-600">
                Уже есть аккаунт?
                <a href="{{ $rLogin }}" class="text-brand-600 hover:text-brand-700 font-semibold ml-1">Войти</a>
            </div>
        </div>
    </div>
@endsection
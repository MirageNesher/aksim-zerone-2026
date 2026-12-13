@extends('layouts.app')

@section('title', 'Вход — MebelShop')

@section('content')
    <div class="card" style="max-width:420px;margin:0 auto;">
        <h1>Вход</h1>
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <p><input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required style="width:100%;"></p>
            <p><input type="password" name="password" placeholder="Пароль" required style="width:100%;"></p>
            <p><label><input type="checkbox" name="remember" value="1"> Запомнить меня</label></p>
            <button type="submit" class="btn">Войти</button>
        </form>
        <p><a href="{{ route('password.request') }}">Забыли пароль?</a> | <a href="{{ route('register') }}">Регистрация</a></p>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Регистрация — MebelShop')

@section('content')
    <div class="card" style="max-width:420px;margin:0 auto;">
        <h1>Регистрация</h1>
        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <p><input type="text" name="name" value="{{ old('name') }}" placeholder="Имя" required style="width:100%;"></p>
            <p><input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required style="width:100%;"></p>
            <p><input type="text" name="phone" value="{{ old('phone') }}" placeholder="Телефон" style="width:100%;"></p>
            <p><input type="password" name="password" placeholder="Пароль" required style="width:100%;"></p>
            <p><input type="password" name="password_confirmation" placeholder="Повторите пароль" required style="width:100%;"></p>
            <button type="submit" class="btn">Зарегистрироваться</button>
        </form>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Восстановление пароля — MebelShop')

@section('content')
    <div class="card" style="max-width:420px;margin:0 auto;">
        <h1>Восстановление пароля</h1>
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <p><input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required style="width:100%;"></p>
            <button type="submit" class="btn">Отправить ссылку</button>
        </form>
    </div>
@endsection

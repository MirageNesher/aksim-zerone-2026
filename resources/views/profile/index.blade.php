@extends('layouts.app')

@section('title', 'Личный кабинет — MebelShop')

@section('content')
    <h1>Личный кабинет</h1>

    <div class="card">
        <h2>Профиль</h2>
        <form method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PATCH')
            <p><input type="text" name="name" value="{{ old('name', $user->name) }}" placeholder="Имя" required></p>
            <p><input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="Телефон"></p>
            <button type="submit" class="btn">Сохранить</button>
        </form>
    </div>

    <div class="card">
        <h2>Мои адреса</h2>
        @foreach ($addresses as $address)
            <div style="border-bottom:1px solid #e5e7eb; padding:8px 0;">
                <strong>{{ $address->label ?: 'Адрес' }}</strong>: {{ $address->city?->name }}, {{ $address->street }}, {{ $address->building }}
                <form method="POST" action="{{ route('profile.addresses.destroy', $address) }}" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secondary">Удалить</button>
                </form>
            </div>
        @endforeach

        <h3>Добавить адрес</h3>
        <form method="POST" action="{{ route('profile.addresses.store') }}">
            @csrf
            <select name="city_id" required>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}">{{ $city->name }}</option>
                @endforeach
            </select>
            <input type="text" name="street" placeholder="Улица" required>
            <input type="text" name="building" placeholder="Дом" required>
            <input type="text" name="apartment" placeholder="Квартира">
            <button type="submit" class="btn">Добавить</button>
        </form>
    </div>

    <div class="card">
        <h2>Последние заказы</h2>
        <p><a href="{{ route('profile.orders') }}">Все заказы</a></p>
        @foreach ($orders as $order)
            <div style="border-bottom:1px solid #e5e7eb; padding:8px 0;">
                <a href="{{ route('profile.orders.show', $order) }}">{{ $order->order_number }}</a>
                — {{ $order->status }} — {{ number_format((float) $order->total, 0, '.', ' ') }} ₽
            </div>
        @endforeach
    </div>
@endsection

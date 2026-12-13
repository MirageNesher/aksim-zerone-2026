@extends('layouts.app')

@section('title', 'Оформление заказа — MebelShop')

@section('content')
    <h1>Оформление заказа</h1>

    <form method="POST" action="{{ route('checkout.store') }}" class="card">
        @csrf
        <h3>Контактные данные</h3>
        <p><input type="text" name="customer_name" value="{{ old('customer_name', $user?->name) }}" placeholder="Имя" required></p>
        <p><input type="text" name="customer_phone" value="{{ old('customer_phone', $user?->phone) }}" placeholder="Телефон" required></p>
        <p><input type="email" name="customer_email" value="{{ old('customer_email', $user?->email) }}" placeholder="Email"></p>

        <h3>Доставка</h3>
        <p>
            <select name="delivery_method">
                <option value="courier">Курьер</option>
                <option value="pickup">Самовывоз</option>
            </select>
        </p>
        <p>
            <select name="city_id">
                <option value="">Выберите город</option>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}" @selected(old('city_id') == $city->id)>{{ $city->name }}</option>
                @endforeach
            </select>
        </p>
        <p><input type="text" name="street" value="{{ old('street') }}" placeholder="Улица"></p>
        <p><input type="text" name="building" value="{{ old('building') }}" placeholder="Дом"></p>
        <p><input type="text" name="apartment" value="{{ old('apartment') }}" placeholder="Квартира"></p>
        <p><input type="text" name="floor" value="{{ old('floor') }}" placeholder="Этаж"></p>
        <p><label><input type="checkbox" name="has_elevator" value="1"> Есть лифт</label></p>
        <p><textarea name="delivery_comment" placeholder="Комментарий к доставке">{{ old('delivery_comment') }}</textarea></p>

        <h3>Оплата</h3>
        <p>
            <label><input type="radio" name="payment_method" value="online" checked> Онлайн картой (FakePay)</label>
            <label><input type="radio" name="payment_method" value="cash_on_delivery"> Наличными при получении</label>
        </p>

        <p><strong>Итого к оплате (без учёта доставки): {{ number_format($total, 0, '.', ' ') }} ₽</strong></p>
        <button type="submit" class="btn">Подтвердить заказ</button>
    </form>
@endsection

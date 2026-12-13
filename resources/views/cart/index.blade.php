@extends('layouts.app')

@section('title', 'Корзина — MebelShop')

@section('content')
    <h1>Корзина ({{ $items_count }})</h1>

    @if (empty($items))
        <div class="card">
            <p>Ваша корзина пуста.</p>
            <a href="{{ route('catalog.index') }}" class="btn">Перейти в каталог</a>
        </div>
    @else
        <div class="card">
            <table>
                <thead>
                <tr>
                    <th>Товар</th>
                    <th>Цена</th>
                    <th>Количество</th>
                    <th>Услуги</th>
                    <th>Сумма</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($items as $row)
                    <tr>
                        <td>
                            <a href="{{ route('product.show', $row['product']->slug) }}">{{ $row['product']->name }}</a>
                            @if ($row['variant'])
                                <div><small>{{ $row['variant']->name }}</small></div>
                            @endif
                        </td>
                        <td>{{ number_format($row['unit_price'], 0, '.', ' ') }} ₽</td>
                        <td>
                            <form method="POST" action="{{ route('cart.update', $row['model']) }}">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="quantity" value="{{ $row['quantity'] }}" min="1" max="{{ max(1, $row['available_stock']) }}" style="width:70px;">
                                <button type="submit" class="btn btn-secondary">Обновить</button>
                            </form>
                        </td>
                        <td>{{ number_format($row['services_total'], 0, '.', ' ') }} ₽</td>
                        <td>{{ number_format($row['line_total'], 0, '.', ' ') }} ₽</td>
                        <td>
                            <form method="POST" action="{{ route('cart.remove', $row['model']) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-secondary">Удалить</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="card">
            <form method="POST" action="{{ route('cart.promo') }}">
                @csrf
                <input type="text" name="code" value="{{ $promo_code?->code ?? '' }}" placeholder="Промокод">
                <button type="submit" class="btn btn-secondary">Применить промокод</button>
            </form>
        </div>

        <div class="card">
            <p>Товары: {{ number_format($subtotal, 0, '.', ' ') }} ₽</p>
            @if ($services_cost > 0)
                <p>Доп. услуги: {{ number_format($services_cost, 0, '.', ' ') }} ₽</p>
            @endif
            @if ($discount_amount > 0)
                <p>Скидка: -{{ number_format($discount_amount, 0, '.', ' ') }} ₽</p>
            @endif
            <p><strong>Итого: {{ number_format($total, 0, '.', ' ') }} ₽</strong></p>
            <a href="{{ route('checkout.index') }}" class="btn">Оформить заказ</a>
        </div>
    @endif
@endsection

@extends('layouts.app')

@section('title', 'Отслеживание заказа — MebelShop')

@section('content')
    <h1>Отслеживание заказа</h1>

    <form method="GET" action="{{ route('orders.track') }}" class="card">
        <input type="text" name="order_number" value="{{ $orderNumber }}" placeholder="Номер заказа" required>
        <input type="text" name="phone" value="{{ $phone }}" placeholder="Телефон">
        <input type="email" name="email" value="{{ $email }}" placeholder="Или Email">
        <button type="submit" class="btn">Найти</button>
    </form>

    @if ($error)
        <div class="alert alert-error">{{ $error }}</div>
    @endif

    @if ($order)
        <div class="card">
            <h2>Заказ {{ $order->order_number }}</h2>
            <p>Статус: <strong>{{ $order->status }}</strong></p>
            <p>Оплата: {{ $order->payment_status }}</p>
            <p>Доставка: {{ $order->delivery_status }}</p>
            <p>Сумма: {{ number_format((float) $order->total, 0, '.', ' ') }} ₽</p>

            <h3>История статусов</h3>
            <ul>
                @foreach ($order->statusHistory as $history)
                    <li>{{ $history->created_at }}: {{ $history->to_status }} ({{ $history->comment }})</li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection

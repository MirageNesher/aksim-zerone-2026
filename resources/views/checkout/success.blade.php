@extends('layouts.app')

@section('title', 'Заказ оформлен — MebelShop')

@section('content')
    <div class="card">
        <h1>Спасибо! Заказ {{ $order->order_number }} оформлен</h1>
        <p>Статус: {{ $order->status }}</p>
        <p>Статус оплаты: {{ $order->payment_status }}</p>
        <p>Сумма заказа: <strong>{{ number_format((float) $order->total, 0, '.', ' ') }} ₽</strong></p>

        <h3>Состав заказа</h3>
        <ul>
            @foreach ($order->items as $item)
                <li>{{ $item->product_name }} × {{ $item->quantity }} — {{ number_format((float) $item->total, 0, '.', ' ') }} ₽</li>
            @endforeach
        </ul>

        <a href="{{ route('orders.track', ['order_number' => $order->order_number, 'phone' => $order->customer_phone]) }}" class="btn">
            Отследить заказ
        </a>
    </div>
@endsection

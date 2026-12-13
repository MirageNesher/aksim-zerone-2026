@extends('layouts.app')

@section('title', 'Заказ ' . $order->order_number . ' — MebelShop')

@section('content')
    <div class="card">
        <h1>Заказ {{ $order->order_number }}</h1>
        <p>Статус: {{ $order->status }}</p>
        <p>Оплата: {{ $order->payment_status }}</p>
        <p>Сумма: <strong>{{ number_format((float) $order->total, 0, '.', ' ') }} ₽</strong></p>

        @if ($order->can_be_paid)
            <form method="POST" action="{{ route('orders.pay', $order) }}" style="display:inline;">
                @csrf
                <button type="submit" class="btn">Оплатить</button>
            </form>
        @endif
        @if ($order->can_be_cancelled)
            <form method="POST" action="{{ route('orders.cancel', $order) }}" style="display:inline;">
                @csrf
                <button type="submit" class="btn btn-secondary">Отменить заказ</button>
            </form>
        @endif
        <form method="POST" action="{{ route('orders.repeat', $order) }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn btn-secondary">Повторить заказ</button>
        </form>
    </div>

    <div class="card">
        <h2>Товары</h2>
        <ul>
            @foreach ($order->items as $item)
                <li>{{ $item->product_name }} × {{ $item->quantity }} — {{ number_format((float) $item->total, 0, '.', ' ') }} ₽</li>
            @endforeach
        </ul>
    </div>
@endsection

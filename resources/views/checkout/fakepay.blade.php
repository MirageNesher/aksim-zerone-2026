@extends('layouts.app')

@section('title', 'Оплата заказа — FakePay')

@section('content')
    <div class="card">
        <h1>FakePay — Оплата заказа {{ $payment->order?->order_number }}</h1>
        <p>Сумма: <strong>{{ number_format((float) $payment->amount, 0, '.', ' ') }} ₽</strong></p>
        <p>Статус платежа: {{ $payment->status }}</p>

        @if ($payment->status === \App\Models\Payment::STATUS_REQUIRES_3DS)
            <p>Введите код подтверждения 3DS (осталось попыток: {{ $attemptsLeft }}):</p>
            <form method="POST" action="{{ route('fakepay.process', $payment) }}">
                @csrf
                <input type="text" name="code" placeholder="Код 3DS (1234)" required>
                <button type="submit" class="btn">Подтвердить 3DS</button>
            </form>
        @else
            <form method="POST" action="{{ route('fakepay.process', $payment) }}">
                @csrf
                <p><input type="text" name="card_number" placeholder="Номер карты" required></p>
                <p><input type="text" name="expiry" placeholder="MM/YY"></p>
                <p><input type="text" name="cvv" placeholder="CVV"></p>
                <button type="submit" class="btn">Оплатить</button>
            </form>
        @endif
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Мои заказы — MebelShop')

@section('content')
    <h1>Мои заказы</h1>

    <div class="card">
        <table>
            <thead>
            <tr>
                <th>Номер</th>
                <th>Дата</th>
                <th>Статус</th>
                <th>Сумма</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><a href="{{ route('profile.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                    <td>{{ $order->created_at?->format('d.m.Y H:i') }}</td>
                    <td>{{ $order->status }}</td>
                    <td>{{ number_format((float) $order->total, 0, '.', ' ') }} ₽</td>
                    <td>
                        @if ($order->can_be_paid)
                            <form method="POST" action="{{ route('orders.pay', $order) }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn">Оплатить</button>
                            </form>
                        @endif
                        @if ($order->can_be_cancelled)
                            <form method="POST" action="{{ route('orders.cancel', $order) }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn btn-secondary">Отменить</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('orders.repeat', $order) }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn btn-secondary">Повторить</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">У вас пока нет заказов.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $orders->links() }}
@endsection

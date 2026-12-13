@extends('layouts.app')

@section('title', 'Избранное — MebelShop')

@section('content')
    <h1>Избранное</h1>
    <div class="grid">
        @forelse ($favorites as $fav)
            @if ($fav->product)
                <div class="card">
                    <h3><a href="{{ route('product.show', $fav->product->slug) }}">{{ $fav->product->name }}</a></h3>
                    <p>{{ number_format((float) $fav->product->price, 0, '.', ' ') }} ₽</p>
                    <form method="POST" action="{{ route('favorites.toggle', $fav->product) }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary">Удалить</button>
                    </form>
                </div>
            @endif
        @empty
            <p>Список избранного пуст.</p>
        @endforelse
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Главная — MebelShop')

@section('content')
    <h1>MebelShop</h1>

    @if ($banners->isNotEmpty())
        <section>
            @foreach ($banners as $banner)
                <div class="card">
                    <h2>{{ $banner->title }}</h2>
                    @if ($banner->subtitle)
                        <p>{{ $banner->subtitle }}</p>
                    @endif
                </div>
            @endforeach
        </section>
    @endif

    <section>
        <h2>Категории</h2>
        <div class="grid">
            @foreach ($categories as $cat)
                <div class="card">
                    <a href="{{ route('catalog.index', $cat->slug) }}">{{ $cat->name }}</a>
                </div>
            @endforeach
        </div>
    </section>

    <section>
        <h2>Хиты продаж</h2>
        <div class="grid">
            @foreach ($hits as $product)
                <div class="card">
                    <h3><a href="{{ route('product.show', $product->slug) }}">{{ $product->name }}</a></h3>
                    <p>{{ number_format((float) $product->price, 0, '.', ' ') }} ₽</p>
                </div>
            @endforeach
        </div>
    </section>

    <section>
        <h2>Новинки</h2>
        <div class="grid">
            @foreach ($newProducts as $product)
                <div class="card">
                    <h3><a href="{{ route('product.show', $product->slug) }}">{{ $product->name }}</a></h3>
                    <p>{{ number_format((float) $product->price, 0, '.', ' ') }} ₽</p>
                </div>
            @endforeach
        </div>
    </section>

    <section>
        <h2>Комнаты</h2>
        <div class="grid">
            @foreach ($rooms as $room)
                <div class="card">
                    <a href="{{ route('catalog.index', ['room' => $room->slug]) }}">
                        {{ $room->name }} ({{ $room->products_count }})
                    </a>
                </div>
            @endforeach
        </div>
    </section>
@endsection

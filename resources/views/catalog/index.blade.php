@extends('layouts.app')

@section('title', ($category ? $category->name : 'Каталог') . ' — MebelShop')

@section('content')
    <h1>{{ $category ? $category->name : 'Каталог мебели' }}</h1>

    <form method="GET" action="{{ route('catalog.index', $category?->slug) }}" class="card">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Поиск по названию или SKU">
        <input type="number" name="price_min" value="{{ $filters['price_min'] ?? '' }}" placeholder="Цена от">
        <input type="number" name="price_max" value="{{ $filters['price_max'] ?? '' }}" placeholder="Цена до">
        <select name="sort">
            <option value="popular" @selected($sort === 'popular')>Популярные</option>
            <option value="price_asc" @selected($sort === 'price_asc')>Дешевле</option>
            <option value="price_desc" @selected($sort === 'price_desc')>Дороже</option>
            <option value="newest" @selected($sort === 'newest')>Новинки</option>
            <option value="rating" @selected($sort === 'rating')>По рейтингу</option>
        </select>
        <label><input type="checkbox" name="in_stock" value="1" @checked(!empty($filters['in_stock']))> В наличии</label>
        <label><input type="checkbox" name="discount" value="1" @checked(!empty($filters['discount']))> Со скидкой</label>
        <button type="submit" class="btn">Применить</button>
    </form>

    <div class="grid">
        @forelse ($products as $product)
            <div class="card">
                <h3><a href="{{ route('product.show', $product->slug) }}">{{ $product->name }}</a></h3>
                <p>SKU: {{ $product->sku }}</p>
                <p>
                    <strong>{{ number_format((float) $product->price, 0, '.', ' ') }} ₽</strong>
                    @if ($product->old_price)
                        <del>{{ number_format((float) $product->old_price, 0, '.', ' ') }} ₽</del>
                    @endif
                </p>
                <form method="POST" action="{{ route('cart.add') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn">В корзину</button>
                </form>
            </div>
        @empty
            <p>Товары не найдены.</p>
        @endforelse
    </div>

    {{ $products->links() }}
@endsection

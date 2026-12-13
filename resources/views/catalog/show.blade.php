@extends('layouts.app')

@section('title', $product->meta_title ?: $product->name)

@section('content')
    <div class="card">
        <h1>{{ $product->name }}</h1>
        <p>Артикул: {{ $product->sku }}</p>
        <p>Цена: <strong>{{ number_format((float) $product->price, 0, '.', ' ') }} ₽</strong></p>
        <p>Рейтинг: {{ $product->rating_avg }} ({{ $product->reviews_count }} отзывов)</p>

        @if ($product->short_description)
            <p>{{ $product->short_description }}</p>
        @endif

        <form method="POST" action="{{ route('cart.add') }}">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            @if ($product->variants->isNotEmpty())
                <label>Вариант:
                    <select name="product_variant_id">
                        @foreach ($product->variants as $variant)
                            <option value="{{ $variant->id }}">
                                {{ $variant->name }} — {{ number_format((float) ($variant->price ?? $product->price), 0, '.', ' ') }} ₽ (в наличии: {{ $variant->available_stock }})
                            </option>
                        @endforeach
                    </select>
                </label>
            @endif
            @if ($product->services->isNotEmpty())
                <div>
                    <p>Доп. услуги:</p>
                    @foreach ($product->services as $service)
                        <label>
                            <input type="checkbox" name="service_ids[]" value="{{ $service->id }}">
                            {{ $service->name }} (+{{ number_format((float) ($service->pivot->price ?? $service->price), 0, '.', ' ') }} ₽)
                        </label>
                    @endforeach
                </div>
            @endif
            <input type="number" name="quantity" value="1" min="1">
            <button type="submit" class="btn">Добавить в корзину</button>
        </form>

        @auth
            <form method="POST" action="{{ route('favorites.toggle', $product) }}" style="margin-top:8px;">
                @csrf
                <button type="submit" class="btn btn-secondary">
                    {{ $isFavorite ? 'Убрать из избранного' : 'В избранное' }}
                </button>
            </form>
        @endauth
    </div>

    @if ($product->attributeValues->isNotEmpty())
        <div class="card">
            <h2>Характеристики</h2>
            <table>
                @foreach ($product->attributeValues as $attrVal)
                    <tr>
                        <th>{{ $attrVal->attribute?->name }}</th>
                        <td>{{ $attrVal->value }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <div class="card">
        <h2>Подписаться на поступление</h2>
        <form method="POST" action="{{ route('stock.subscribe', $product) }}">
            @csrf
            <input type="email" name="email" placeholder="Email" value="{{ auth()->user()?->email }}">
            <input type="text" name="phone" placeholder="Телефон" value="{{ auth()->user()?->phone }}">
            <button type="submit" class="btn">Уведомить о поступлении</button>
        </form>
    </div>

    <div class="card">
        <h2>Отзывы ({{ $product->reviews->count() }})</h2>
        @foreach ($product->reviews as $review)
            <div style="border-bottom:1px solid #e5e7eb; padding:8px 0;">
                <strong>{{ $review->author_name }}</strong> — {{ $review->rating }}/5
                @if ($review->is_verified_purchase)
                    <span>(Подтверждённая покупка)</span>
                @endif
                <p>{{ $review->comment }}</p>
            </div>
        @endforeach

        <h3>Оставить отзыв</h3>
        <form method="POST" action="{{ route('reviews.store', $product) }}">
            @csrf
            @guest
                <input type="text" name="author_name" placeholder="Ваше имя" required>
            @endguest
            <select name="rating" required>
                <option value="5">5</option>
                <option value="4">4</option>
                <option value="3">3</option>
                <option value="2">2</option>
                <option value="1">1</option>
            </select>
            <textarea name="comment" placeholder="Ваш отзыв" required></textarea>
            <button type="submit" class="btn">Отправить отзыв</button>
        </form>
    </div>
@endsection

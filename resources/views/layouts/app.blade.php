<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name', 'MebelShop'))</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 0; color: #1f2937; background: #f9fafb; }
        header { background: #111827; color: #fff; padding: 12px 24px; display: flex; gap: 16px; align-items: center; flex-wrap: wrap; }
        header a { color: #f9fafb; text-decoration: none; font-size: 14px; }
        main { max-width: 1200px; margin: 24px auto; padding: 0 16px; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
        .alert-success { background: #d1fae5; color: #065f46; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; margin-bottom: 16px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }
        .btn { display: inline-block; padding: 8px 14px; border-radius: 6px; border: 1px solid #d1d5db; background: #111827; color: #fff; text-decoration: none; cursor: pointer; font-size: 14px; }
        .btn-secondary { background: #fff; color: #111827; }
        input, select, textarea { padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px 12px; border-bottom: 1px solid #e5e7eb; text-align: left; }
    </style>
</head>
<body>
<header>
    <a href="{{ route('home') }}"><strong>MebelShop</strong></a>
    <a href="{{ route('catalog.index') }}">Каталог</a>
    <a href="{{ route('cart.index') }}">Корзина</a>
    <a href="{{ route('orders.track') }}">Отследить заказ</a>
    @auth
        <a href="{{ route('favorites.index') }}">Избранное</a>
        <a href="{{ route('profile.index') }}">{{ auth()->user()->name }}</a>
        <form method="POST" action="{{ route('logout') }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn btn-secondary">Выйти</button>
        </form>
    @else
        <a href="{{ route('login') }}">Войти</a>
        <a href="{{ route('register') }}">Регистрация</a>
    @endauth
</header>

<main>
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-error">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>
</body>
</html>

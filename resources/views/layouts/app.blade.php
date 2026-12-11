<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Админ-панель') — Гик-барахолка</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<header class="header">
    <div class="header__inner">
        <a href="{{ route('home') }}" class="header__logo">Гик-<span>барахолка</span></a>

        <nav class="nav">
            <a href="{{ route('home') }}" @class(['is-active' => request()->routeIs('home')])>Главная</a>
            <a href="{{ route('categories.index') }}" @class(['is-active' => request()->routeIs('categories.*')])>Категории</a>
            <a href="{{ route('adverts.index') }}" @class(['is-active' => request()->routeIs('adverts.*')])>
                Объявления
                @if ($moderationCount > 0)
                    <span class="nav__count" title="На модерации">{{ $moderationCount }}</span>
                @endif
            </a>
            <a href="{{ route('users.index') }}" @class(['is-active' => request()->routeIs('users.*')])>Пользователи</a>
        </nav>

        <div class="header__user">
            <span>{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm">Выйти</button>
            </form>
        </div>
    </div>
</header>

<main class="container">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @yield('content')
</main>

@stack('scripts')
</body>
</html>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход — Гик-барахолка</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="auth">
    <form method="POST" action="{{ route('login.store') }}" class="auth__card" novalidate>
        @csrf

        <div class="auth__title">
            <h1>Гик-барахолка</h1>
            <div class="muted">Вход для модераторов</div>
        </div>

        @error('login')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror

        <div class="field">
            <label for="login">Телефон или email</label>
            <input id="login" name="login" type="text" class="input" value="{{ old('login') }}"
                   placeholder="+7 (700) 000-00-01 или name@mail.kz" autocomplete="username" autofocus required>
        </div>

        <div class="field">
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" class="input @error('password') is-invalid @enderror"
                   autocomplete="current-password" required>
            @error('password')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="btn">Войти</button>
    </form>
</div>
</body>
</html>

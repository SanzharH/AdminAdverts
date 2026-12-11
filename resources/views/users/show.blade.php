@php
    use App\Support\LocalDate;
    use App\Support\Money;
@endphp

@extends('layouts.app')

@section('title', $user->name)

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('users.index') }}" class="muted">← Пользователи</a>
            <h1>{{ $user->name }}</h1>
        </div>
    </div>

    <div class="grid grid--2">
        <section class="card">
            <h2>Данные пользователя</h2>
            <dl class="props">
                <dt>ID</dt><dd>{{ $user->id }}</dd>
                <dt>Телефон</dt><dd>{{ $user->phone_formatted }}</dd>
                <dt>Email</dt><dd>{{ $user->email }}</dd>
                <dt>Роль</dt><dd><span @class(['badge', 'badge-primary' => $user->isModerator()])>{{ $user->role->label() }}</span></dd>
                <dt>Регистрация</dt><dd>{{ LocalDate::format($user->created_at) }}</dd>
            </dl>
        </section>

        <section class="card">
            <h2>Объявления по статусам</h2>
            <div class="grid grid--3">
                @foreach ($statusCounts as $row)
                    <div class="stat">
                        <span class="stat__label"><span class="badge {{ $row['status']->badgeClass() }}">{{ $row['status']->label() }}</span></span>
                        <span class="stat__value">{{ $row['count'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="card card--flush">
        <div class="card__head">
            <h2>Объявления пользователя</h2>
            <span class="muted">всего {{ $adverts->total() }}</span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Заголовок</th>
                    <th>Категория</th>
                    <th class="num">Цена</th>
                    <th>Статус</th>
                    <th>Создано</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($adverts as $advert)
                    <tr>
                        <td class="muted">{{ $advert->id }}</td>
                        <td><a href="{{ route('adverts.show', $advert) }}">{{ $advert->title }}</a></td>
                        <td>{{ $advert->category->full_name }}</td>
                        <td class="num">{{ Money::format($advert->price) }}</td>
                        <td><span class="badge {{ $advert->status->badgeClass() }}">{{ $advert->status->label() }}</span></td>
                        <td class="nowrap">{{ LocalDate::format($advert->created_at) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="table-empty">У пользователя нет объявлений</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $adverts->links('partials.pagination') }}
    </section>
@endsection

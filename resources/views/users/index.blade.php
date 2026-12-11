@php
    use App\Support\LocalDate;

    $sort = $filters['sort'] ?? 'id_asc';
    // Клик по заголовку переключает направление; номер страницы сбрасывается, остальные параметры сохраняются.
    $sortUrl = fn (string $asc, string $desc) => request()->fullUrlWithQuery([
        'sort' => $sort === $desc ? $asc : $desc,
        'page' => null,
    ]);
    $arrow = fn (string $asc, string $desc) => match ($sort) { $asc => ' ↑', $desc => ' ↓', default => '' };
@endphp

@extends('layouts.app')

@section('title', 'Пользователи')

@section('content')
    <div class="page-head">
        <div>
            <h1>Пользователи</h1>
            <div class="muted">Поиск по точному совпадению ID, телефона (в любом формате) или email.</div>
        </div>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('users.index') }}" class="filters" style="grid-template-columns: minmax(260px, 420px) auto">
            <div class="field">
                <label for="q">Поиск</label>
                <input id="q" name="q" type="search" class="input" value="{{ $filters['q'] ?? '' }}"
                       placeholder="ID, +7 (701) 123-45-67 или name@mail.kz">
            </div>
            @isset($filters['sort'])
                <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
            @endisset
            <div class="filters__actions">
                <button type="submit" class="btn">Найти</button>
                @if (isset($filters['q']))
                    <a href="{{ route('users.index', array_filter(['sort' => $filters['sort'] ?? null])) }}" class="btn btn-secondary">Сбросить</a>
                @endif
            </div>
        </form>
    </section>

    <section class="card card--flush">
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><a href="{{ $sortUrl('id_asc', 'id_desc') }}" @class(['is-sorted' => str_starts_with($sort, 'id')])>ID{{ $arrow('id_asc', 'id_desc') }}</a></th>
                    <th>Имя</th>
                    <th>Телефон</th>
                    <th>Email</th>
                    <th>Роль</th>
                    <th class="num"><a href="{{ $sortUrl('published_asc', 'published_desc') }}" @class(['is-sorted' => str_starts_with($sort, 'published')])>Опубликовано{{ $arrow('published_asc', 'published_desc') }}</a></th>
                    <th>Регистрация</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td class="muted">{{ $user->id }}</td>
                        <td><a href="{{ route('users.show', $user) }}">{{ $user->name }}</a></td>
                        <td class="nowrap">{{ $user->phone_formatted }}</td>
                        <td>{{ $user->email }}</td>
                        <td>
                            <span @class(['badge', 'badge-primary' => $user->isModerator()])>{{ $user->role->label() }}</span>
                        </td>
                        <td class="num">{{ $user->published_adverts_count }}</td>
                        <td class="nowrap">{{ LocalDate::format($user->created_at) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="table-empty">Никого не нашлось</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links('partials.pagination') }}
    </section>
@endsection

@php
    use App\Support\LocalDate;
    use App\Support\Money;
@endphp

@extends('layouts.app')

@section('title', 'Главная')

@section('content')
    <div class="page-head">
        <div>
            <h1>Здравствуйте, {{ auth()->user()->name }}!</h1>
            <div class="muted">Сводка по платформе на {{ LocalDate::format(now()) }} (Asia/Almaty)</div>
        </div>
    </div>

    <div class="grid grid--2">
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

        <section class="card">
            <h2>Пользователи по ролям</h2>
            <div class="grid grid--2">
                @foreach ($roleCounts as $row)
                    <div class="stat">
                        <span class="stat__label">{{ $row['role']->label() }}</span>
                        <span class="stat__value">{{ $row['count'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="card card--flush">
        <div class="card__head">
            <h2>Платные услуги</h2>
            <span class="muted">Выручка за {{ now(LocalDate::timezone())->translatedFormat('F Y') }}</span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Услуга</th>
                    <th>Код</th>
                    <th class="num">Тариф</th>
                    <th class="num">Активно сейчас</th>
                    <th class="num">Выручка за месяц</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($serviceStats as $row)
                    <tr>
                        <td>{{ $row['type']->label() }}</td>
                        <td><span class="badge badge-primary">{{ $row['type']->value }}</span></td>
                        <td class="num">{{ $row['type']->durationDays() }} дн. / {{ Money::format($row['type']->price()) }}</td>
                        <td class="num">{{ $row['active'] }}</td>
                        <td class="num">{{ Money::format($row['revenue']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid grid--2">
        <section class="card card--flush">
            <div class="card__head">
                <h2>Топ-{{ config('adverts.top_limit') }} по цене</h2>
                <span class="muted">только опубликованные</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Объявление</th>
                        <th class="num">Цена</th>
                        <th>Опубликовано</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($topAdverts as $advert)
                        <tr>
                            <td class="muted">{{ $loop->iteration }}</td>
                            <td>
                                <a href="{{ route('adverts.show', $advert) }}">{{ $advert->title }}</a>
                                <div class="muted">{{ $advert->category->full_name }}</div>
                            </td>
                            <td class="num">{{ Money::format($advert->price) }}</td>
                            <td class="nowrap">{{ LocalDate::format($advert->published_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="table-empty">Опубликованных объявлений пока нет</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card card--flush">
            <div class="card__head">
                <h2>Последние выгрузки</h2>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Модератор</th>
                        <th>Фильтры</th>
                        <th class="num">Строк</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($latestExports as $log)
                        <tr>
                            <td class="nowrap">{{ LocalDate::format($log->created_at) }}</td>
                            <td>{{ $log->user->name }}</td>
                            <td class="muted">
                                @forelse (array_filter($log->filters, fn ($v) => $v !== null && $v !== '' && $v !== []) as $key => $value)
                                    {{ $key }}: {{ is_array($value) ? implode(', ', $value) : $value }}@if (! $loop->last);@endif
                                @empty
                                    без фильтров
                                @endforelse
                            </td>
                            <td class="num">{{ $log->rows_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="table-empty">Выгрузок ещё не было</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

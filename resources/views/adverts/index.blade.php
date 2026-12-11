@php
    use App\Enums\AdvertStatus;
    use App\Queries\AdvertListQuery;
    use App\Support\LocalDate;
    use App\Support\Money;

    $sort = $filters['sort'] ?? 'created_desc';
    $selectedStatuses = $filters['status'] ?? [];

    // Заголовок-ссылка: первый клик — $first, повторный — противоположное направление. Фильтры сохраняются.
    $sortUrl = function (string $first, string $second) use ($sort) {
        return request()->fullUrlWithQuery(['sort' => $sort === $first ? $second : $first, 'page' => null]);
    };
    $arrow = fn (string $asc, string $desc) => match ($sort) { $asc => ' ↑', $desc => ' ↓', default => '' };

    $roots = $categories->whereNull('parent_id');
    $childrenByParent = $categories->whereNotNull('parent_id')->groupBy('parent_id');
    $hasFilters = collect($filters)->except('sort')->isNotEmpty();
@endphp

@extends('layouts.app')

@section('title', 'Объявления')

@section('content')
    <div class="page-head">
        <div>
            <h1>Объявления</h1>
            <div class="muted">Найдено: {{ $adverts->total() }}</div>
        </div>
        <div class="page-head__actions">
            {{-- Те же фильтры и сортировка, что сейчас на странице; выгружаются все страницы. --}}
            <a href="{{ route('adverts.export', $filters) }}" class="btn btn-secondary">⬇ Экспорт в CSV ({{ $adverts->total() }})</a>
        </div>
    </div>

    @if ($invalidFilters)
        <div class="alert alert-warning">
            Некорректные значения фильтров проигнорированы: {{ implode(', ', $invalidFilters) }}.
        </div>
    @endif

    <section class="card">
        <form method="GET" action="{{ route('adverts.index') }}" id="filters">
            <div class="filters">
                <div class="field" style="grid-column: span 2">
                    <label for="q">Поиск</label>
                    <input id="q" name="q" type="search" class="input" value="{{ $filters['q'] ?? '' }}"
                           placeholder="Заголовок, текст, категория или автор">
                </div>

                <div class="field">
                    <label for="category_id">Категория</label>
                    <select id="category_id" name="category_id" class="select">
                        <option value="">Все категории</option>
                        @foreach ($roots as $root)
                            <option value="{{ $root->id }}" @selected((int) ($filters['category_id'] ?? 0) === $root->id)>
                                {{ $root->name }}{{ $childrenByParent->has($root->id) ? ' (вся)' : '' }}
                            </option>
                            @foreach ($childrenByParent->get($root->id, []) as $child)
                                <option value="{{ $child->id }}" @selected((int) ($filters['category_id'] ?? 0) === $child->id)>
                                    &nbsp;&nbsp;&nbsp;{{ $root->name }} / {{ $child->name }}
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <span class="label">Цена, ₸</span>
                    <div class="range">
                        <input name="price_from" type="number" min="0" step="0.01" class="input" placeholder="от" value="{{ $filters['price_from'] ?? '' }}">
                        <input name="price_to" type="number" min="0" step="0.01" class="input" placeholder="до" value="{{ $filters['price_to'] ?? '' }}">
                    </div>
                </div>

                <div class="field">
                    <span class="label">Дата создания</span>
                    <div class="range">
                        <input name="created_from" type="date" class="input" value="{{ $filters['created_from'] ?? '' }}" aria-label="с">
                        <input name="created_to" type="date" class="input" value="{{ $filters['created_to'] ?? '' }}" aria-label="по">
                    </div>
                </div>

                <div class="field">
                    <label for="sort">Сортировка</label>
                    <select id="sort" name="sort" class="select">
                        @foreach (AdvertListQuery::sortLabels() as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <span class="label">Статус</span>
                    <div class="actions" style="flex-wrap: wrap; gap: 12px">
                        @foreach (AdvertStatus::cases() as $status)
                            <label class="checkbox">
                                <input type="checkbox" name="status[]" value="{{ $status->value }}" @checked(in_array($status->value, $selectedStatuses, true))>
                                {{ $status->label() }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="field">
                    <span class="label">Платные услуги</span>
                    <label class="checkbox">
                        <input type="checkbox" name="with_services" value="1" @checked(isset($filters['with_services']))>
                        только с активными
                    </label>
                </div>

                <div class="filters__actions">
                    <button type="submit" class="btn">Применить</button>
                    @if ($hasFilters)
                        <a href="{{ route('adverts.index') }}" class="btn btn-secondary">Сбросить</a>
                    @endif
                </div>
            </div>
        </form>
    </section>

    <section class="card card--flush">
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Фото</th>
                    <th>Заголовок</th>
                    <th>Категория</th>
                    <th class="num"><a href="{{ $sortUrl('price_asc', 'price_desc') }}" @class(['is-sorted' => str_starts_with($sort, 'price')])>Цена{{ $arrow('price_asc', 'price_desc') }}</a></th>
                    <th>Автор</th>
                    <th>Статус</th>
                    <th class="num"><a href="{{ $sortUrl('views_desc', 'views_asc') }}" @class(['is-sorted' => str_starts_with($sort, 'views')])>Просмотры{{ $arrow('views_asc', 'views_desc') }}</a></th>
                    <th><a href="{{ $sortUrl('created_desc', 'created_asc') }}" @class(['is-sorted' => str_starts_with($sort, 'created')])>Создано{{ $arrow('created_asc', 'created_desc') }}</a></th>
                    <th>Услуги</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($adverts as $advert)
                    <tr>
                        <td class="muted">{{ $advert->id }}</td>
                        <td>
                            @if ($advert->first_photo_path)
                                <img src="{{ asset($advert->first_photo_path) }}" alt="" class="thumb" loading="lazy">
                            @else
                                <span class="thumb thumb--empty">нет фото</span>
                            @endif
                        </td>
                        <td><a href="{{ route('adverts.show', $advert) }}">{{ $advert->title }}</a></td>
                        <td>{{ $advert->category_path }}</td>
                        <td class="num">{{ Money::format($advert->price) }}</td>
                        <td>{{ $advert->author_name }}</td>
                        <td><span class="badge {{ $advert->status->badgeClass() }}">{{ $advert->status->label() }}</span></td>
                        <td class="num">{{ $advert->views }}</td>
                        <td class="nowrap">{{ LocalDate::format($advert->created_at) }}</td>
                        <td>
                            <div class="badges">
                                @foreach ($advert->active_service_types as $type)
                                    <span class="badge {{ $type->badgeClass() }}" title="{{ $type->label() }}">{{ $type->value }}</span>
                                @endforeach
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="table-empty">По заданным фильтрам ничего не найдено</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $adverts->links('partials.pagination') }}
    </section>
@endsection

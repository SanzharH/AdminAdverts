@php
    use App\Enums\AdvertStatus;
    use App\Enums\ServiceState;
    use App\Enums\ServiceType;
    use App\Support\LocalDate;
    use App\Support\Money;

    $canChangeStatus = $statusDecision->allowed();
    $transitions = $advert->status->allowedTransitions();
    $isPublished = $advert->status === AdvertStatus::Published;
@endphp

@extends('layouts.app')

@section('title', 'Объявление #'.$advert->id)

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('adverts.index') }}" class="muted">← Назад</a>
            <h1>#{{ $advert->id }} {{ $advert->title }}</h1>
            <div class="muted">{{ $advert->category->full_name }}</div>
        </div>
        <span class="badge {{ $advert->status->badgeClass() }}" style="font-size: 14px">{{ $advert->status->label() }}</span>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid--2">
        <section class="card">
            <h2>Объявление</h2>
            <dl class="props">
                <dt>ID</dt><dd>{{ $advert->id }}</dd>
                <dt>Цена</dt><dd><strong>{{ Money::format($advert->price) }}</strong></dd>
                <dt>Категория</dt><dd>{{ $advert->category->full_name }}</dd>
                <dt>Статус</dt><dd><span class="badge {{ $advert->status->badgeClass() }}">{{ $advert->status->label() }}</span></dd>
                <dt>Просмотры</dt><dd>{{ $advert->views }}</dd>
                <dt>Создано</dt><dd>{{ LocalDate::format($advert->created_at) }}</dd>
                <dt>Опубликовано</dt><dd>{{ LocalDate::format($advert->published_at) ?: '—' }}</dd>
            </dl>
            <h2 style="margin-top: 20px">Текст</h2>
            <div style="white-space: pre-line">{{ $advert->body }}</div>
        </section>

        <div>
            <section class="card">
                <h2>Смена статуса</h2>
                @if ($transitions === [])
                    <div class="muted">Из статуса «{{ $advert->status->label() }}» переходов нет.</div>
                @else
                    @unless ($canChangeStatus)
                        <div class="alert alert-warning">{{ $statusDecision->message() }}</div>
                    @endunless
                    <div class="actions">
                        @foreach ($transitions as $target)
                            @if ($target->requiresReason())
                                <button type="button" class="btn btn-danger" data-open="decline-dialog" @disabled(! $canChangeStatus)>
                                    {{ $target === AdvertStatus::Declined ? 'Отклонить' : $target->label() }}
                                </button>
                            @else
                                <form method="POST" action="{{ route('adverts.status', $advert) }}">
                                    @csrf
                                    <input type="hidden" name="to" value="{{ $target->value }}">
                                    <input type="hidden" name="expected_status" value="{{ $advert->status->value }}">
                                    <button type="submit" class="btn btn-success" @disabled(! $canChangeStatus)>Опубликовать</button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                    @if ($isPublished && $canChangeStatus)
                        <div class="muted" style="margin-top: 8px">При отклонении все активные и запланированные услуги будут отключены.</div>
                    @endif
                @endif
            </section>

            <section class="card">
                <h2>Автор</h2>
                <dl class="props">
                    <dt>ID</dt><dd>{{ $advert->author->id }}</dd>
                    <dt>Имя</dt><dd><a href="{{ route('users.show', $advert->author) }}">{{ $advert->author->name }}</a>
                        @if ($advert->author->isModerator()) <span class="badge badge-primary">модератор</span> @endif</dd>
                    <dt>Телефон</dt><dd>{{ $advert->author->phone_formatted }}</dd>
                    <dt>Email</dt><dd>{{ $advert->author->email }}</dd>
                    <dt>Объявления</dt>
                    <dd class="badges">
                        @foreach ($authorCounts as $row)
                            <span class="badge {{ $row['status']->badgeClass() }}">{{ $row['status']->label() }}: {{ $row['count'] }}</span>
                        @endforeach
                    </dd>
                </dl>
            </section>
        </div>
    </div>

    <section class="card">
        <h2>Фото ({{ $advert->photos->count() }})</h2>
        @if ($advert->photos->isEmpty())
            <div class="muted">Фотографий нет</div>
        @else
            <div class="gallery">
                @foreach ($advert->photos as $photo)
                    <img src="{{ $photo->url }}" alt="Фото {{ $loop->iteration }}" data-lightbox loading="lazy">
                @endforeach
            </div>
        @endif
    </section>

    <section class="card card--flush">
        <div class="card__head">
            <h2>Платные услуги</h2>
            @if ($isPublished)
                <form method="POST" action="{{ route('adverts.services.store', $advert) }}" class="actions">
                    @csrf
                    <select name="type" class="select" style="width: auto" aria-label="Услуга">
                        @foreach (ServiceType::cases() as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }} — {{ $type->durationDays() }} дн., {{ Money::format($type->price()) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm">Подключить</button>
                </form>
            @else
                <span class="muted">Подключить услугу можно только к опубликованному объявлению</span>
            @endif
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Услуга</th>
                    <th>Начало</th>
                    <th>Окончание</th>
                    <th class="num">Цена</th>
                    <th>Подключил</th>
                    <th>Состояние</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($advert->services as $service)
                    @php($state = $service->state())
                    <tr>
                        <td><span class="badge {{ $service->type->badgeClass() }}">{{ $service->type->value }}</span> {{ $service->type->label() }}</td>
                        <td class="nowrap">{{ LocalDate::format($service->starts_at) }}</td>
                        <td class="nowrap">{{ LocalDate::format($service->ends_at) }}</td>
                        <td class="num">{{ Money::format($service->price) }}</td>
                        <td>{{ $service->creator->name }}</td>
                        <td>
                            <span @class(['badge',
                                'badge-success' => $state === ServiceState::Active,
                                'badge-primary' => $state === ServiceState::Scheduled,
                                'badge-muted' => $state === ServiceState::Expired,
                                'badge-danger' => $state === ServiceState::Cancelled,
                            ])>{{ $state->label() }}</span>
                            @if ($state === ServiceState::Cancelled)
                                <div class="muted">{{ LocalDate::format($service->cancelled_at) }}{{ $service->canceller ? ', '.$service->canceller->name : '' }}</div>
                            @endif
                        </td>
                        <td class="text-right">
                            @if (in_array($state, [ServiceState::Active, ServiceState::Scheduled], true))
                                <form method="POST" action="{{ route('adverts.services.cancel', [$advert, $service]) }}"
                                      onsubmit="return confirm('Отключить услугу? Запланированные продления этого типа тоже будут отменены.')">
                                    @csrf
                                    <button type="submit" class="btn-link danger">Отключить</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="table-empty">Услуг не подключали</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card card--flush">
        <div class="card__head"><h2>История статусов</h2></div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Дата</th>
                    <th>Модератор</th>
                    <th>Изменение</th>
                    <th>Причина</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($advert->statusHistory as $entry)
                    <tr>
                        <td class="nowrap">{{ LocalDate::format($entry->created_at) }}</td>
                        <td>{{ $entry->moderator->name }}</td>
                        <td class="nowrap">
                            <span class="badge {{ $entry->from_status->badgeClass() }}">{{ $entry->from_status->label() }}</span>
                            →
                            <span class="badge {{ $entry->to_status->badgeClass() }}">{{ $entry->to_status->label() }}</span>
                        </td>
                        <td>{{ $entry->reason ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="table-empty">Статус ещё не менялся</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Отклонение: причина обязательна. --}}
    @if (in_array(AdvertStatus::Declined, $transitions, true) && $canChangeStatus)
        <dialog class="modal" id="decline-dialog" @if ($errors->has('reason')) data-autoopen @endif>
            <form method="POST" action="{{ route('adverts.status', $advert) }}">
                @csrf
                <input type="hidden" name="to" value="{{ AdvertStatus::Declined->value }}">
                <input type="hidden" name="expected_status" value="{{ $advert->status->value }}">
                <div class="modal__head">
                    <h2>Отклонить объявление</h2>
                    <button type="button" class="modal__close" data-close aria-label="Закрыть">×</button>
                </div>
                <div class="modal__body">
                    <div class="field">
                        <label for="reason">Причина (не короче 10 символов)</label>
                        <textarea id="reason" name="reason" class="textarea @error('reason') is-invalid @enderror" minlength="10" maxlength="1000" required>{{ old('reason') }}</textarea>
                        @error('reason')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>
                    @if ($isPublished)
                        <div class="alert alert-warning" style="margin: 0">Активные и запланированные услуги будут отключены.</div>
                    @endif
                </div>
                <div class="modal__foot">
                    <button type="button" class="btn btn-secondary" data-close>Отмена</button>
                    <button type="submit" class="btn btn-danger">Отклонить</button>
                </div>
            </form>
        </dialog>
    @endif

    <dialog class="lightbox" id="lightbox"><img src="" alt=""></dialog>
@endsection

@push('scripts')
    <script>
        (() => {
            document.querySelectorAll('[data-open]').forEach((button) => {
                button.addEventListener('click', () => document.getElementById(button.dataset.open)?.showModal());
            });
            document.querySelectorAll('dialog.modal').forEach((dialog) => {
                dialog.querySelectorAll('[data-close]').forEach((el) => el.addEventListener('click', () => dialog.close()));
                if (dialog.hasAttribute('data-autoopen')) dialog.showModal();
            });

            // Увеличенное фото по клику; закрывается кликом или Esc.
            const lightbox = document.getElementById('lightbox');
            document.querySelectorAll('[data-lightbox]').forEach((img) => {
                img.addEventListener('click', () => {
                    lightbox.querySelector('img').src = img.src;
                    lightbox.showModal();
                });
            });
            lightbox.addEventListener('click', () => lightbox.close());
        })();
    </script>
@endpush

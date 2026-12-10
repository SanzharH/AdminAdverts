@extends('layouts.app')

@section('title', 'Категории')

@section('content')
    <div class="page-head">
        <div>
            <h1>Категории</h1>
            <div class="muted">Два уровня: корневые категории и их подкатегории. У корня счётчики включают подкатегории.</div>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('categories.create') }}" class="btn">+ Добавить категорию</a>
        </div>
    </div>

    <section class="card card--flush">
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Название</th>
                    <th>Slug</th>
                    <th class="num">Опубликовано</th>
                    <th class="num">Всего объявлений</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($roots as $root)
                    @include('categories._row', [
                        'category' => $root,
                        'published' => $root->tree_published,
                        'total' => $root->tree_total,
                        'isRoot' => true,
                    ])
                    @foreach ($root->children as $child)
                        @include('categories._row', [
                            'category' => $child,
                            'published' => $child->adverts_published,
                            'total' => $child->adverts_total,
                            'isRoot' => false,
                        ])
                    @endforeach
                @empty
                    <tr><td colspan="6" class="table-empty">Категорий пока нет</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $roots->withQueryString()->links('partials.pagination') }}
    </section>

    {{-- Одно окно подтверждения удаления на всю страницу. --}}
    <dialog class="modal" id="delete-dialog">
        <form method="POST" id="delete-form">
            @csrf
            @method('DELETE')
            <div class="modal__head">
                <h2>Удалить категорию?</h2>
                <button type="button" class="modal__close" data-close aria-label="Закрыть">×</button>
            </div>
            <div class="modal__body">
                Категория «<strong id="delete-name"></strong>» будет удалена без возможности восстановления.
            </div>
            <div class="modal__foot">
                <button type="button" class="btn btn-secondary" data-close>Отмена</button>
                <button type="submit" class="btn btn-danger">Удалить</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
    <script>
        (() => {
            const dialog = document.getElementById('delete-dialog');
            document.querySelectorAll('[data-delete-url]').forEach((button) => {
                button.addEventListener('click', () => {
                    document.getElementById('delete-form').action = button.dataset.deleteUrl;
                    document.getElementById('delete-name').textContent = button.dataset.deleteName;
                    dialog.showModal();
                });
            });
            dialog.querySelectorAll('[data-close]').forEach((el) => el.addEventListener('click', () => dialog.close()));
        })();
    </script>
@endpush

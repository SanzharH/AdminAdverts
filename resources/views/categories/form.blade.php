@extends('layouts.app')

@php($isEdit = $category->exists)

@section('title', $isEdit ? 'Редактирование категории' : 'Новая категория')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('categories.index') }}" class="muted">← Категории</a>
            <h1>{{ $isEdit ? 'Категория «'.$category->name.'»' : 'Новая категория' }}</h1>
        </div>
    </div>

    <section class="card" style="max-width: 560px">
        <form method="POST" action="{{ $isEdit ? route('categories.update', $category) : route('categories.store') }}" novalidate>
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="field">
                <label for="name">Название</label>
                <input id="name" name="name" type="text" class="input @error('name') is-invalid @enderror"
                       value="{{ old('name', $category->name) }}" maxlength="100" autofocus required>
                @error('name')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="parent_id">Родительская категория</label>
                <select id="parent_id" name="parent_id" class="select @error('parent_id') is-invalid @enderror"
                        @disabled($hasChildren ?? false)>
                    <option value="">— нет, это корневая категория —</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id) === (string) $parent->id)>
                            {{ $parent->name }}
                        </option>
                    @endforeach
                </select>
                @if ($hasChildren ?? false)
                    {{-- disabled-поле не отправляется, поэтому передаём текущее значение скрыто. --}}
                    <input type="hidden" name="parent_id" value="{{ $category->parent_id }}">
                    <span class="muted">У категории есть подкатегории, поэтому перенести её нельзя.</span>
                @else
                    <span class="muted">В списке только корневые категории: подкатегорию нельзя сделать родителем.</span>
                @endif
                @error('parent_id')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <span class="label">Slug</span>
                @if ($isEdit)
                    <code>{{ $category->slug }}</code>
                    <span class="muted">При переименовании slug не меняется.</span>
                @else
                    <span class="muted">Сгенерируется из названия автоматически (транслитерация, при совпадении — суффикс -2, -3…).</span>
                @endif
            </div>

            <div class="actions">
                <button type="submit" class="btn">{{ $isEdit ? 'Сохранить' : 'Создать' }}</button>
                <a href="{{ route('categories.index') }}" class="btn btn-secondary">Отмена</a>
            </div>
        </form>
    </section>
@endsection

<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Базовый запрос для страниц-списков (GET с фильтрами).
 *
 * Обычный FormRequest при ошибке делает редирект назад. Для фильтров это
 * неудобно, поэтому некорректные значения (status=foo, price_from=abc)
 * просто отбрасываются: страница открывается без них, а не падает с 500.
 * Правила по-прежнему описываются в rules() наследника.
 */
abstract class ListRequest extends FormRequest
{
    /** @var list<string> Поля, не прошедшие валидацию. */
    private array $invalid = [];

    public function authorize(): bool
    {
        // Права на просмотр списка проверяет Policy в контроллере.
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        // status.0 → status: отбрасываем поле целиком.
        $this->invalid = collect($validator->errors()->keys())
            ->map(fn (string $key) => Str::before($key, '.'))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Только корректные и непустые фильтры из запроса.
     *
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return collect(array_keys($this->rules()))
            ->map(fn (string $key) => Str::before($key, '.'))
            ->unique()
            ->diff($this->invalid)
            ->mapWithKeys(fn (string $key) => [$key => $this->input($key)])
            ->reject(fn ($value) => $value === null || $value === '' || $value === [])
            ->all();
    }

    /** @return list<string> */
    public function invalidFilters(): array
    {
        return $this->invalid;
    }
}

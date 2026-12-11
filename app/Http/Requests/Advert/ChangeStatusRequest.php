<?php

namespace App\Http\Requests\Advert;

use App\Enums\AdvertStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Смена статуса объявления.
 * Здесь проверяется только форма запроса. Допустимость перехода и то, что статус
 * не изменил другой модератор, проверяет AdvertStatusService под блокировкой строки.
 */
class ChangeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        // AdvertPolicy::changeStatus — правило П7, при отказе 403.
        return $this->user()->can('changeStatus', $this->route('advert'));
    }

    public function rules(): array
    {
        return [
            'to' => ['required', Rule::enum(AdvertStatus::class)],
            // Статус, который был у объявления, когда модератор открыл страницу.
            'expected_status' => ['required', Rule::enum(AdvertStatus::class)],
            'reason' => [
                Rule::requiredIf(fn () => $this->input('to') === AdvertStatus::Declined->value),
                'nullable',
                'string',
                'min:10',
                'max:1000',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'to' => 'новый статус',
            'expected_status' => 'текущий статус',
            'reason' => 'причина',
        ];
    }

    public function targetStatus(): AdvertStatus
    {
        return AdvertStatus::from($this->validated('to'));
    }

    public function expectedStatus(): AdvertStatus
    {
        return AdvertStatus::from($this->validated('expected_status'));
    }
}

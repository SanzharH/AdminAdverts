<?php

namespace App\Http\Requests\Advert;

use App\Enums\AdvertStatus;
use App\Http\Requests\ListRequest;
use App\Queries\AdvertListQuery;
use Illuminate\Validation\Rule;

/**
 * Фильтры списка объявлений (и CSV-экспорта).
 * Некорректные значения отбрасываются базовым ListRequest, а не дают 500.
 * Специально без exists:categories — это лишний SQL-запрос на каждую страницу;
 * несуществующая категория просто даст пустой результат.
 */
class AdvertIndexRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'array'],
            'status.*' => [Rule::enum(AdvertStatus::class)],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'price_from' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'price_to' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'created_from' => ['nullable', 'date_format:Y-m-d'],
            'created_to' => ['nullable', 'date_format:Y-m-d'],
            'with_services' => ['nullable', Rule::in(['1'])],
            'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(array_keys(AdvertListQuery::SORTS))],
        ];
    }
}

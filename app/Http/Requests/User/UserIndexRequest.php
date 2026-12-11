<?php

namespace App\Http\Requests\User;

use App\Http\Requests\ListRequest;
use Illuminate\Validation\Rule;

class UserIndexRequest extends ListRequest
{
    public const SORTS = ['id_asc', 'id_desc', 'published_desc', 'published_asc'];

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
        ];
    }
}

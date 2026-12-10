<?php

namespace App\Http\Requests\Category;

use App\Models\Category;

class StoreCategoryRequest extends CategoryRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Category::class);
    }
}

<?php

namespace App\Http\Requests\Category;

use App\Models\Category;

class UpdateCategoryRequest extends CategoryRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->category());
    }

    protected function category(): Category
    {
        return $this->route('category');
    }
}

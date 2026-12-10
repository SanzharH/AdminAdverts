<?php

namespace App\Http\Requests\Category;

use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Общая валидация создания и редактирования категории.
 */
abstract class CategoryRequest extends FormRequest
{
    /** Редактируемая категория (null при создании). */
    protected function category(): ?Category
    {
        return null;
    }

    public function rules(): array
    {
        $category = $this->category();
        $parentId = $this->integer('parent_id') ?: null;

        return [
            'parent_id' => [
                'nullable',
                'integer',
                'exists:categories,id',
                // Только два уровня: родителем может быть лишь корневая категория.
                function (string $attribute, mixed $value, Closure $fail) {
                    $parent = Category::find($value);
                    if ($parent && ! $parent->isRoot()) {
                        $fail('Подкатегорию нельзя сделать родителем другой категории.');
                    }
                },
                ...($category ? [$this->moveRule($category)] : []),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
                // Название уникально внутри одного родителя (в БД — составной UNIQUE).
                Rule::unique('categories', 'name')
                    ->where(fn ($query) => $parentId === null
                        ? $query->whereNull('parent_id')
                        : $query->where('parent_id', $parentId))
                    ->ignore($category?->id),
            ],
        ];
    }

    /** Ограничения при смене родителя у существующей категории. */
    private function moveRule(Category $category): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($category) {
            $newParentId = $value === null ? null : (int) $value;

            if ($newParentId === $category->id) {
                $fail('Категория не может быть родителем самой себя.');

                return;
            }

            $isMove = $newParentId !== $category->parent_id;
            if ($isMove && $category->children()->exists()) {
                $fail('Перенести можно только категорию без подкатегорий.');
            }
        };
    }

    public function attributes(): array
    {
        return [
            'name' => 'название',
            'parent_id' => 'родительская категория',
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'У этого родителя уже есть категория с таким названием.',
        ];
    }
}

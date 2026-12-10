<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Str;

/**
 * Генерирует уникальный slug категории из названия.
 * Кириллица транслитерируется: «Настольные игры» → nastolnye-igry.
 * Если slug занят, добавляется суффикс: aksessuary, aksessuary-2, aksessuary-3...
 */
class CategorySlugGenerator
{
    public function generate(string $name): string
    {
        $base = Str::slug($name, '-', 'ru');

        if ($base === '') {
            $base = 'category';
        }

        // Одним запросом забираем все занятые варианты base и base-N.
        $taken = Category::query()
            ->where('slug', $base)
            ->orWhere('slug', 'like', $base.'-%')
            ->pluck('slug')
            ->flip();

        if (! $taken->has($base)) {
            return $base;
        }

        $suffix = 2;
        while ($taken->has($base.'-'.$suffix)) {
            $suffix++;
        }

        return $base.'-'.$suffix;
    }
}

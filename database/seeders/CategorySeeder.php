<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Services\CategorySlugGenerator;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /** Корневая категория => подкатегории. */
    private const TREE = [
        'LEGO' => ['Technic', 'City', 'Star Wars', 'Аксессуары'],
        'Настольные игры' => ['Стратегии', 'Карточные', 'Аксессуары'],
        'Книги' => ['Фантастика', 'Фэнтези', 'Манга'],
        'Сувениры' => ['Фигурки', 'Кружки', 'Постеры'],
        'Комиксы' => ['Marvel', 'DC'],
        // Контрольные записи.
        'Пустая категория' => [],
        'Только отклонённые' => [],
    ];

    public function run(CategorySlugGenerator $slugs): void
    {
        foreach (self::TREE as $rootName => $children) {
            $root = Category::create([
                'name' => $rootName,
                'slug' => $slugs->generate($rootName),
            ]);

            foreach ($children as $childName) {
                // Вторая «Аксессуары» получит slug aksessuary-2.
                Category::create([
                    'parent_id' => $root->id,
                    'name' => $childName,
                    'slug' => $slugs->generate($childName),
                ]);
            }
        }
    }
}

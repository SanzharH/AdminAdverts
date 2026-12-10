<?php

namespace App\Services;

use App\Enums\AdvertStatus;
use App\Models\Category;
use App\Support\Plural;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public function __construct(private readonly CategorySlugGenerator $slugs) {}

    /**
     * Дерево категорий: страница корневых категорий + их подкатегории.
     * Счётчики объявлений считаются в SQL (withCount), без циклов с запросами.
     * У корня счётчики = свои объявления + объявления всех подкатегорий.
     */
    public function tree(): LengthAwarePaginator
    {
        // Принимает и Builder (корни), и HasMany (children при eager loading).
        $withCounts = fn ($query) => $query->withCount([
            'adverts as adverts_total',
            'adverts as adverts_published' => fn (Builder $q) => $q->where('status', AdvertStatus::Published),
        ]);

        $roots = $withCounts(Category::query()->roots())
            ->with(['children' => $withCounts])
            ->orderBy('name')
            ->paginate(config('adverts.per_page'));

        // Суммируем уже загруженные числа — дополнительных запросов нет.
        foreach ($roots as $root) {
            $root->tree_total = $root->adverts_total + $root->children->sum('adverts_total');
            $root->tree_published = $root->adverts_published + $root->children->sum('adverts_published');
        }

        return $roots;
    }

    /** Корневые категории для выпадающего списка «Родитель». */
    public function rootOptions(?Category $except = null)
    {
        return Category::query()
            ->roots()
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function create(array $data): Category
    {
        return Category::create([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'slug' => $this->slugs->generate($data['name']),
        ]);
    }

    /** Slug при переименовании не меняется — ссылки на категорию остаются рабочими. */
    public function update(Category $category, array $data): Category
    {
        $category->update([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
        ]);

        return $category;
    }

    /**
     * Удаление запрещено, если есть подкатегории или привязанные объявления в любом статусе.
     * Это же гарантирует БД (внешние ключи ON DELETE RESTRICT), здесь — понятное сообщение.
     */
    public function delete(Category $category): void
    {
        $children = $category->children()->count();
        if ($children > 0) {
            throw ValidationException::withMessages([
                'category' => 'Нельзя удалить: есть '.Plural::make($children, ['подкатегория', 'подкатегории', 'подкатегорий']),
            ]);
        }

        $adverts = $category->adverts()->count();
        if ($adverts > 0) {
            throw ValidationException::withMessages([
                'category' => 'Нельзя удалить: привязано '.Plural::make($adverts, ['объявление', 'объявления', 'объявлений']),
            ]);
        }

        $category->delete();
    }
}

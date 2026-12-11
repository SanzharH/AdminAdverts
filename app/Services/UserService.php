<?php

namespace App\Services;

use App\Enums\AdvertStatus;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class UserService
{
    /**
     * Список пользователей с числом опубликованных объявлений.
     * Счётчик — через withCount (подзапрос в том же SQL), без подсчёта в цикле.
     */
    public function list(array $filters): LengthAwarePaginator
    {
        $query = User::query()->withCount([
            'adverts as published_adverts_count' => fn (Builder $q) => $q->where('status', AdvertStatus::Published),
        ]);

        if (isset($filters['q'])) {
            $this->applySearch($query, $filters['q']);
        }

        match ($filters['sort'] ?? 'id_asc') {
            'published_desc' => $query->orderByDesc('published_adverts_count')->orderBy('id'),
            'published_asc' => $query->orderBy('published_adverts_count')->orderBy('id'),
            'id_desc' => $query->orderByDesc('id'),
            default => $query->orderBy('id'),
        };

        return $query->paginate(config('adverts.per_page'))->withQueryString();
    }

    /**
     * Одно поле ищет сразу по ID, телефону и email. Совпадение только точное.
     *
     * Важно про ID: в MySQL сравнение `id = '5abc'` приводит строку к числу 5
     * и находит пользователя с ID 5. Поэтому строку считаем ID, только если она
     * состоит из одних цифр, и передаём в запрос уже целое число.
     */
    private function applySearch(Builder $query, string $search): void
    {
        $search = trim($search);
        $conditions = [];

        if (ctype_digit($search)) {
            $conditions[] = ['id', (int) $search];
        }

        $phone = Phone::normalize($search);
        if ($phone !== null) {
            $conditions[] = ['phone', $phone];
        }

        if (str_contains($search, '@')) {
            // Email в БД хранится в нижнем регистре.
            $conditions[] = ['email', mb_strtolower($search)];
        }

        if ($conditions === []) {
            // Строка не похожа ни на ID, ни на телефон, ни на email — ничего не найдено.
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(function (Builder $q) use ($conditions) {
            foreach ($conditions as [$column, $value]) {
                $q->orWhere($column, $value);
            }
        });
    }

    /**
     * Количество объявлений пользователя по каждому статусу (одним GROUP BY).
     *
     * @return array<string, array{status: AdvertStatus, count: int}>
     */
    public function advertCountsByStatus(User $user): array
    {
        $counts = $user->adverts()
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $result = [];
        foreach (AdvertStatus::cases() as $status) {
            $result[$status->value] = ['status' => $status, 'count' => (int) ($counts[$status->value] ?? 0)];
        }

        return $result;
    }

    public function adverts(User $user): LengthAwarePaginator
    {
        return $user->adverts()
            ->with('category.parent')
            ->latest()
            ->latest('id')
            ->paginate(config('adverts.per_page'));
    }
}

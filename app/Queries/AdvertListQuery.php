<?php

namespace App\Queries;

use App\Models\Advert;
use App\Models\AdvertPhoto;
use App\Models\AdvertService;
use App\Support\LocalDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;

/**
 * Запрос списка объявлений с фильтрами и сортировкой.
 * Один и тот же запрос используют страница списка и CSV-экспорт,
 * поэтому выгрузка совпадает со списком и по фильтрам, и по порядку.
 *
 * Чтобы страница укладывалась в несколько SQL-запросов при любом числе строк,
 * связанные данные берутся не отдельными запросами, а в том же SELECT:
 * - категория, родитель и автор — через JOIN;
 * - первое фото и коды активных услуг — через подзапросы.
 */
class AdvertListQuery
{
    /** Сортировка => [колонка, направление]. Первая — по умолчанию. */
    public const SORTS = [
        'created_desc' => ['adverts.created_at', 'desc'],
        'created_asc' => ['adverts.created_at', 'asc'],
        'price_asc' => ['adverts.price', 'asc'],
        'price_desc' => ['adverts.price', 'desc'],
        'views_desc' => ['adverts.views', 'desc'],
        'views_asc' => ['adverts.views', 'asc'],
    ];

    public function build(array $filters): Builder
    {
        $query = Advert::query()
            ->join('categories as c', 'c.id', '=', 'adverts.category_id')
            ->leftJoin('categories as pc', 'pc.id', '=', 'c.parent_id')
            ->join('users as u', 'u.id', '=', 'adverts.user_id')
            ->select('adverts.*')
            ->addSelect([
                'c.name as category_name',
                'pc.name as parent_category_name',
                'u.name as author_name',
                'u.phone as author_phone',
                'u.email as author_email',
            ])
            ->addSelect([
                // Путь к первому фото по порядку сортировки.
                'first_photo_path' => AdvertPhoto::query()
                    ->select('path')
                    ->whereColumn('advert_photos.advert_id', 'adverts.id')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->limit(1),
                // Коды активных сейчас услуг через пробел — тот же scope active(), что и везде.
                'active_service_codes' => AdvertService::query()
                    ->active()
                    ->whereColumn('advert_services.advert_id', 'adverts.id')
                    ->selectRaw("GROUP_CONCAT(DISTINCT advert_services.type ORDER BY advert_services.type SEPARATOR ' ')"),
            ]);

        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters['sort'] ?? null);

        return $query;
    }

    /**
     * Те же строки и в том же порядке, что и build(), но читаются из БД частями.
     *
     * Встроенный lazyById() здесь не подходит: он всегда сортирует по id, а экспорт
     * должен сохранять выбранную сортировку (цена, просмотры, дата). Поэтому используется
     * тот же приём, что внутри lazyById, — keyset-пагинация, только по паре
     * (колонка сортировки, id): следующая порция начинается строго после последней
     * строки предыдущей. В отличие от OFFSET, это не замедляется к концу и не
     * пропускает/дублирует строки.
     *
     * @return LazyCollection<int, Advert>
     */
    public function lazyInOrder(array $filters, int $chunkSize = 1000): LazyCollection
    {
        [$column, $direction] = self::SORTS[$filters['sort'] ?? null] ?? self::SORTS['created_desc'];
        $attribute = Str::after($column, '.');
        $operator = $direction === 'asc' ? '>' : '<';

        return LazyCollection::make(function () use ($filters, $chunkSize, $column, $attribute, $operator) {
            $after = null;

            do {
                $query = $this->build($filters);

                if ($after !== null) {
                    [$lastValue, $lastId] = $after;
                    $query->where(fn (Builder $q) => $q
                        ->where($column, $operator, $lastValue)
                        ->orWhere(fn (Builder $q) => $q
                            ->where($column, $lastValue)
                            ->where('adverts.id', $operator, $lastId)));
                }

                $chunk = $query->limit($chunkSize)->get();

                foreach ($chunk as $advert) {
                    yield $advert;
                }

                if ($chunk->isNotEmpty()) {
                    $last = $chunk->last();
                    $after = [$last->getRawOriginal($attribute), $last->id];
                }
            } while ($chunk->count() === $chunkSize);
        });
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['status'])) {
            $query->whereIn('adverts.status', $filters['status']);
        }

        // Корневая категория включает свои подкатегории — подзапросом, без лишнего запроса.
        if (isset($filters['category_id'])) {
            $categoryId = (int) $filters['category_id'];
            $query->where(fn (Builder $q) => $q
                ->where('adverts.category_id', $categoryId)
                ->orWhereIn('adverts.category_id', fn ($sub) => $sub
                    ->select('id')->from('categories')->where('parent_id', $categoryId)));
        }

        if (isset($filters['price_from'])) {
            $query->where('adverts.price', '>=', $filters['price_from']);
        }
        if (isset($filters['price_to'])) {
            $query->where('adverts.price', '<=', $filters['price_to']);
        }

        // Даты из формы — календарные дни по Алматы; в БД время в UTC.
        if (isset($filters['created_from'])) {
            $query->where('adverts.created_at', '>=', $this->localDayStart($filters['created_from']));
        }
        if (isset($filters['created_to'])) {
            $query->where('adverts.created_at', '<', $this->localDayStart($filters['created_to'])->addDay());
        }

        if (! empty($filters['with_services'])) {
            $query->whereHas('activeServices');
        }

        if (isset($filters['q'])) {
            $this->applySearch($query, $filters['q']);
        }
    }

    /**
     * Каждое слово должно найтись хотя бы в одном поле: заголовок, текст,
     * категория, родительская категория, имя автора.
     * Регистр не важен: колонки в collation utf8mb4_unicode_ci (регистронезависимая).
     */
    private function applySearch(Builder $query, string $search): void
    {
        $words = preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $pattern = '%'.$this->escapeLike($word).'%';

            $query->where(fn (Builder $q) => $q
                ->where('adverts.title', 'like', $pattern)
                ->orWhere('adverts.body', 'like', $pattern)
                ->orWhere('c.name', 'like', $pattern)
                ->orWhere('pc.name', 'like', $pattern)
                ->orWhere('u.name', 'like', $pattern));
        }
    }

    /**
     * % и _ в LIKE — шаблоны «любые символы» и «один символ».
     * Экранируем их (и сам символ экранирования \), чтобы искались буквально.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /** При равных значениях порядок по id в том же направлении — сортировка стабильна. */
    private function applySort(Builder $query, ?string $sort): void
    {
        [$column, $direction] = self::SORTS[$sort] ?? self::SORTS['created_desc'];

        $query->orderBy($column, $direction)->orderBy('adverts.id', $direction);
    }

    private function localDayStart(string $date): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $date, LocalDate::timezone())->startOfDay()->utc();
    }

    /** Подписи сортировок для формы. */
    public static function sortLabels(): array
    {
        return [
            'created_desc' => 'Сначала новые',
            'created_asc' => 'Сначала старые',
            'price_asc' => 'Сначала дешёвые',
            'price_desc' => 'Сначала дорогие',
            'views_desc' => 'Больше просмотров',
            'views_asc' => 'Меньше просмотров',
        ];
    }
}

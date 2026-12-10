<?php

namespace App\Services;

use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\ExportLog;
use App\Models\User;
use App\Support\LocalDate;
use Illuminate\Support\Collection;

/**
 * Данные для главной страницы админ-панели.
 */
class DashboardService
{
    /**
     * Количество объявлений по каждому статусу одним запросом с GROUP BY.
     * Статусы без объявлений тоже выводятся (с нулём).
     *
     * @return array<string, array{status: AdvertStatus, count: int}>
     */
    public function advertCountsByStatus(): array
    {
        $counts = Advert::query()
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return $this->fillEnum(AdvertStatus::cases(), $counts, 'status');
    }

    /** @return array<string, array{role: UserRole, count: int}> */
    public function userCountsByRole(): array
    {
        $counts = User::query()
            ->selectRaw('role, COUNT(*) AS total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return $this->fillEnum(UserRole::cases(), $counts, 'role');
    }

    /**
     * Топ опубликованных объявлений по цене (вариант 7).
     * При равной цене выше то, что опубликовано позже; id — для стабильного порядка.
     */
    public function topAdverts(): Collection
    {
        return Advert::query()
            ->with('category.parent')
            ->where('status', AdvertStatus::Published)
            ->orderByDesc('price')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit((int) config('adverts.top_limit'))
            ->get();
    }

    /**
     * По каждому типу услуг: сколько активно сейчас и выручка за текущий месяц.
     * Месяц считается в поясе Asia/Almaty, границы переводятся в UTC для запроса.
     * В выручку входят все подключения месяца, включая потом отключённые вручную:
     * деньги за них были получены в момент подключения.
     *
     * @return list<array{type: ServiceType, active: int, revenue: string}>
     */
    public function serviceStats(): array
    {
        $active = AdvertService::query()
            ->active()
            ->selectRaw('type, COUNT(*) AS total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $monthStart = now(LocalDate::timezone())->startOfMonth();
        $revenue = AdvertService::query()
            ->where('created_at', '>=', $monthStart->copy()->utc())
            ->where('created_at', '<', $monthStart->copy()->addMonth()->utc())
            ->selectRaw('type, SUM(price) AS total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return array_map(fn (ServiceType $type) => [
            'type' => $type,
            'active' => (int) ($active[$type->value] ?? 0),
            'revenue' => (string) ($revenue[$type->value] ?? '0.00'),
        ], ServiceType::cases());
    }

    public function latestExports(): Collection
    {
        return ExportLog::query()
            ->with('user')
            ->latest('created_at')
            ->latest('id')
            ->limit(5)
            ->get();
    }

    /**
     * Дополняет результат GROUP BY нулями для отсутствующих значений enum.
     *
     * @param  list<\BackedEnum>  $cases
     */
    private function fillEnum(array $cases, Collection $counts, string $key): array
    {
        $result = [];
        foreach ($cases as $case) {
            $result[$case->value] = [$key => $case, 'count' => (int) ($counts[$case->value] ?? 0)];
        }

        return $result;
    }
}

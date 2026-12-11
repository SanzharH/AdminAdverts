<?php

namespace App\Services;

use App\Enums\AdvertStatus;
use App\Enums\ServiceState;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Подключение и отключение платных услуг объявления.
 */
class PaidServiceManager
{
    /**
     * Подключает услугу. Если услуга того же типа уже активна или запланирована,
     * новая запись начинается в момент окончания последней — это продление,
     * а не две одновременные услуги одного типа.
     *
     * Строка объявления блокируется, чтобы два одновременных подключения
     * не посчитали «последнее окончание» по одним и тем же данным.
     */
    public function connect(Advert $advert, ServiceType $type, User $moderator): AdvertService
    {
        return DB::transaction(function () use ($advert, $type, $moderator) {
            /** @var Advert $locked */
            $locked = Advert::query()->lockForUpdate()->findOrFail($advert->id);

            if ($locked->status !== AdvertStatus::Published) {
                throw ValidationException::withMessages([
                    'type' => 'Подключить услугу можно только к опубликованному объявлению.',
                ]);
            }

            $now = now();

            // Окончание последней активной или запланированной услуги этого типа.
            $lastEnd = $locked->services()
                ->where('type', $type)
                ->whereNull('cancelled_at')
                ->where('ends_at', '>', $now)
                ->max('ends_at');

            // max() возвращает строку из БД (UTC, как и часовой пояс приложения).
            $start = $lastEnd ? Carbon::parse($lastEnd) : $now;

            return $locked->services()->create([
                'type' => $type,
                'starts_at' => $start,
                'ends_at' => $start->copy()->addDays($type->durationDays()),
                // Цена копируется из тарифа: изменение тарифа не затронет эту запись.
                'price' => $type->price(),
                'created_by' => $moderator->id,
            ]);
        });
    }

    /**
     * Ручное отключение: запись не удаляется, сохраняются дата и автор отключения.
     * Вместе с ней отменяются запланированные (более поздние) записи того же типа.
     */
    public function cancel(AdvertService $service, User $moderator): void
    {
        DB::transaction(function () use ($service, $moderator) {
            Advert::query()->lockForUpdate()->findOrFail($service->advert_id);

            /** @var AdvertService $locked */
            $locked = AdvertService::query()->findOrFail($service->id);

            if (! in_array($locked->state(), [ServiceState::Active, ServiceState::Scheduled], true)) {
                throw ValidationException::withMessages([
                    'service' => 'Отключить можно только активную или запланированную услугу.',
                ]);
            }

            AdvertService::query()
                ->where('advert_id', $locked->advert_id)
                ->where('type', $locked->type)
                ->whereNull('cancelled_at')
                ->where(fn ($q) => $q
                    ->whereKey($locked->id)
                    ->orWhere(fn ($q) => $q
                        ->where('starts_at', '>', now())
                        ->where('starts_at', '>=', $locked->starts_at)))
                ->update([
                    'cancelled_at' => now(),
                    'cancelled_by' => $moderator->id,
                ]);
        });
    }

    /**
     * Отключает все активные и запланированные услуги объявления.
     * Вызывается из AdvertStatusService внутри его транзакции (published → declined).
     */
    public function cancelAllForAdvert(Advert $advert, User $moderator): int
    {
        return AdvertService::query()
            ->where('advert_id', $advert->id)
            ->whereNull('cancelled_at')
            ->where('ends_at', '>', now())
            ->update([
                'cancelled_at' => now(),
                'cancelled_by' => $moderator->id,
            ]);
    }
}

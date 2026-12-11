<?php

namespace App\Services;

use App\Enums\AdvertStatus;
use App\Models\Advert;
use App\Models\AdvertStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdvertStatusService
{
    public const CONFLICT_MESSAGE = 'Статус объявления уже изменён другим модератором';

    public function __construct(private readonly PaidServiceManager $services) {}

    /**
     * Меняет статус объявления.
     *
     * Всё выполняется в одной транзакции, строка объявления блокируется
     * (SELECT ... FOR UPDATE). Если два модератора жмут кнопки одновременно,
     * второй ждёт окончания транзакции первого, затем видит уже новый статус
     * и получает ошибку «уже изменён другим модератором».
     */
    public function change(Advert $advert, AdvertStatus $to, AdvertStatus $expected, ?string $reason, User $moderator): Advert
    {
        return DB::transaction(function () use ($advert, $to, $expected, $reason, $moderator) {
            /** @var Advert $locked */
            $locked = Advert::query()->lockForUpdate()->findOrFail($advert->id);
            $from = $locked->status;

            if ($from !== $expected) {
                throw ValidationException::withMessages(['status' => self::CONFLICT_MESSAGE]);
            }

            if (! $from->canTransitionTo($to)) {
                throw ValidationException::withMessages([
                    'status' => "Переход «{$from->label()}» → «{$to->label()}» недопустим.",
                ]);
            }

            $locked->status = $to;

            if ($to === AdvertStatus::Published && $locked->published_at === null) {
                $locked->published_at = now();
            }

            $locked->save();

            // Снятое с публикации объявление теряет активные и запланированные услуги — в той же транзакции.
            if ($from === AdvertStatus::Published && $to === AdvertStatus::Declined) {
                $this->services->cancelAllForAdvert($locked, $moderator);
            }

            AdvertStatusHistory::create([
                'advert_id' => $locked->id,
                'moderator_id' => $moderator->id,
                'from_status' => $from,
                'to_status' => $to,
                'reason' => $reason,
                'created_at' => now(),
            ]);

            return $locked;
        });
    }
}

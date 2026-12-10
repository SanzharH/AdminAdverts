<?php

namespace App\Enums;

/**
 * Состояние платной услуги. В БД не хранится, а вычисляется
 * из дат начала/окончания и отметки о ручном отключении.
 */
enum ServiceState: string
{
    case Active = 'active';
    case Scheduled = 'scheduled';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Активна',
            self::Scheduled => 'Запланирована',
            self::Expired => 'Истекла',
            self::Cancelled => 'Отключена вручную',
        };
    }
}

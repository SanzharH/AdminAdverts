<?php

namespace App\Enums;

enum ServiceType: string
{
    case Top = 'top';
    case Highlight = 'highlight';
    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Top => 'Поднятие в топ',
            self::Highlight => 'Выделение цветом',
            self::Urgent => 'Срочно',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Top => 'badge-primary',
            self::Highlight => 'badge-warning',
            self::Urgent => 'badge-danger',
        };
    }

    /** Срок действия в днях (из config/adverts.php). */
    public function durationDays(): int
    {
        return (int) config("adverts.services.{$this->value}.days");
    }

    /** Текущая цена тарифа в тенге, строкой — как DECIMAL(10,2). */
    public function price(): string
    {
        return (string) config("adverts.services.{$this->value}.price");
    }
}

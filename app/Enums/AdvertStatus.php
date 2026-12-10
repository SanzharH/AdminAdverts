<?php

namespace App\Enums;

enum AdvertStatus: string
{
    case Moderation = 'moderation';
    case Published = 'published';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Moderation => 'На модерации',
            self::Published => 'Опубликовано',
            self::Declined => 'Отклонено',
        };
    }

    /** CSS-класс бейджа для интерфейса. */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Moderation => 'badge-warning',
            self::Published => 'badge-success',
            self::Declined => 'badge-danger',
        };
    }

    /**
     * Статусы, в которые можно перейти из текущего.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Moderation => [self::Published, self::Declined],
            self::Published => [self::Declined],
            self::Declined => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** Для перехода в этот статус нужна причина. */
    public function requiresReason(): bool
    {
        return $this === self::Declined;
    }
}

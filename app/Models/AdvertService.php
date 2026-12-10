<?php

namespace App\Models;

use App\Enums\ServiceState;
use App\Enums\ServiceType;
use Database\Factories\AdvertServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'advert_id', 'type', 'starts_at', 'ends_at', 'price',
    'created_by', 'cancelled_at', 'cancelled_by',
])]
class AdvertService extends Model
{
    /** @use HasFactory<AdvertServiceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => ServiceType::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'price' => 'decimal:2',
        ];
    }

    public function advert(): BelongsTo
    {
        return $this->belongsTo(Advert::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Услуга активна, если начало <= сейчас < окончание и её не отключили вручную.
     * Единственное место, где описано это условие: используется в списке,
     * на главной и в экспорте.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $now = now();

        $query->whereNull($query->qualifyColumn('cancelled_at'))
            ->where($query->qualifyColumn('starts_at'), '<=', $now)
            ->where($query->qualifyColumn('ends_at'), '>', $now);
    }

    /** Запланированные: ещё не начались и не отключены. */
    #[Scope]
    protected function scheduled(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('cancelled_at'))
            ->where($query->qualifyColumn('starts_at'), '>', now());
    }

    /** Состояние для показа на странице объявления. */
    public function state(): ServiceState
    {
        $now = now();

        return match (true) {
            $this->cancelled_at !== null => ServiceState::Cancelled,
            $this->starts_at->gt($now) => ServiceState::Scheduled,
            $this->ends_at->lte($now) => ServiceState::Expired,
            default => ServiceState::Active,
        };
    }
}

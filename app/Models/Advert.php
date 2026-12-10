<?php

namespace App\Models;

use App\Enums\AdvertStatus;
use Database\Factories\AdvertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'category_id', 'title', 'body', 'price', 'views', 'status', 'published_at'])]
class Advert extends Model
{
    /** @use HasFactory<AdvertFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => AdvertStatus::class,
            'price' => 'decimal:2',
            'views' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Фото в порядке сортировки. */
    public function photos(): HasMany
    {
        return $this->hasMany(AdvertPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Первое фото по порядку сортировки (миниатюра в списке).
     * ofMany при eager loading выбирает по одному фото на объявление одним запросом.
     */
    public function firstPhoto(): HasOne
    {
        return $this->hasOne(AdvertPhoto::class)->ofMany(
            ['sort_order' => 'min', 'id' => 'min'],
        );
    }

    /** Все услуги: активные, запланированные, истёкшие, отключённые. */
    public function services(): HasMany
    {
        return $this->hasMany(AdvertService::class);
    }

    /** Только активные сейчас услуги (через общий scope active()). */
    public function activeServices(): HasMany
    {
        return $this->hasMany(AdvertService::class)->active();
    }

    /** История смены статусов, сначала новые. */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(AdvertStatusHistory::class)->latest('created_at')->latest('id');
    }
}

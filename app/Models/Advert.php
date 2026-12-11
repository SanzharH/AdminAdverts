<?php

namespace App\Models;

use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use Database\Factories\AdvertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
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

    /*
    | Поля ниже заполняются только в AdvertListQuery (JOIN и подзапросы).
    */

    /** «Родитель / Категория» из колонок category_name и parent_category_name. */
    protected function categoryPath(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->parent_category_name
                ? $this->parent_category_name.' / '.$this->category_name
                : $this->category_name,
        );
    }

    /** @return list<ServiceType> Активные услуги из колонки active_service_codes. */
    protected function activeServiceTypes(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->active_service_codes
                ? array_map(ServiceType::from(...), explode(' ', $this->active_service_codes))
                : [],
        );
    }

    /** История смены статусов, сначала новые. */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(AdvertStatusHistory::class)->latest('created_at')->latest('id');
    }
}

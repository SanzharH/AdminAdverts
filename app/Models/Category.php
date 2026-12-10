<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['parent_id', 'name', 'slug'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function adverts(): HasMany
    {
        return $this->hasMany(Advert::class);
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    /** Корневые категории. */
    #[Scope]
    protected function roots(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /**
     * «Родитель / Категория» или просто название для корня.
     * Требует подгруженного parent (with('category.parent')), иначе будет лишний запрос.
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->parent ? $this->parent->name.' / '.$this->name : $this->name,
        );
    }
}

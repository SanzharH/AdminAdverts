<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['advert_id', 'path', 'sort_order'])]
class AdvertPhoto extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function advert(): BelongsTo
    {
        return $this->belongsTo(Advert::class);
    }

    /** path хранится относительно папки public. */
    protected function url(): Attribute
    {
        return Attribute::make(
            get: fn () => asset($this->path),
        );
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'filters', 'rows_count'])]
class ExportLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'rows_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

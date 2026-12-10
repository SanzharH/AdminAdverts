<?php

namespace App\Models;

use App\Enums\AdvertStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['advert_id', 'moderator_id', 'from_status', 'to_status', 'reason', 'created_at'])]
class AdvertStatusHistory extends Model
{
    protected $table = 'advert_status_history';

    // В таблице только created_at: записи журнала не редактируются.
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'from_status' => AdvertStatus::class,
            'to_status' => AdvertStatus::class,
        ];
    }

    public function advert(): BelongsTo
    {
        return $this->belongsTo(Advert::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderator_id');
    }
}

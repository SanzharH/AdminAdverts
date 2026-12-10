<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\Phone;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'phone', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /** Email всегда сохраняется без пробелов и в нижнем регистре. */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : mb_strtolower(trim($value)),
        );
    }

    /** Телефон всегда сохраняется нормализованным (7XXXXXXXXXX). */
    protected function phone(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => Phone::normalize($value) ?? $value,
        );
    }

    /** Телефон для показа: +7 (XXX) XXX-XX-XX. */
    protected function phoneFormatted(): Attribute
    {
        return Attribute::make(
            get: fn () => Phone::format($this->phone),
        );
    }

    public function isModerator(): bool
    {
        return $this->role === UserRole::Moderator;
    }

    public function adverts(): HasMany
    {
        return $this->hasMany(Advert::class);
    }
}

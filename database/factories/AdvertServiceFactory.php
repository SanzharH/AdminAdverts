<?php

namespace Database\Factories;

use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * По умолчанию — активная услуга, начавшаяся сутки назад.
 *
 * @extends Factory<AdvertService>
 */
class AdvertServiceFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement(ServiceType::cases());
        $start = now()->subDay();

        return [
            'advert_id' => Advert::factory()->published(),
            'type' => $type,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addDays($type->durationDays()),
            'price' => $type->price(),
            'created_by' => User::factory()->moderator(),
            'created_at' => $start,
        ];
    }

    public function ofType(ServiceType $type): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => $type,
            'ends_at' => $attributes['starts_at']->copy()->addDays($type->durationDays()),
            'price' => $type->price(),
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(function (array $attributes) {
            $type = $attributes['type'];
            $start = now()->addDay();

            return [
                'starts_at' => $start,
                'ends_at' => $start->copy()->addDays($type->durationDays()),
                'created_at' => now(),
            ];
        });
    }

    public function expired(): static
    {
        return $this->state(function (array $attributes) {
            $type = $attributes['type'];
            $start = now()->subDays($type->durationDays() + 5);

            return [
                'starts_at' => $start,
                'ends_at' => $start->copy()->addDays($type->durationDays()),
                'created_at' => $start,
            ];
        });
    }

    public function cancelled(User $by): static
    {
        return $this->state(fn () => [
            'cancelled_at' => now()->subHour(),
            'cancelled_by' => $by->id,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\AdvertStatus;
use App\Models\Advert;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Advert>
 */
class AdvertFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'price' => fake()->numberBetween(500, 100000).'.00',
            'views' => 0,
            'status' => AdvertStatus::Moderation,
            'published_at' => null,
        ];
    }

    public function onModeration(): static
    {
        return $this->state(fn () => [
            'status' => AdvertStatus::Moderation,
            'published_at' => null,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => AdvertStatus::Published,
            'published_at' => now()->subDays(fake()->numberBetween(1, 30)),
            'views' => fake()->numberBetween(0, 3000),
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn () => [
            'status' => AdvertStatus::Declined,
        ]);
    }
}

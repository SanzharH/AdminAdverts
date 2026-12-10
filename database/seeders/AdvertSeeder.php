<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Advert;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\Support\AdvertGenerator;
use Illuminate\Database\Seeder;

/**
 * Добивает количество объявлений до 1000 случайными записями.
 */
class AdvertSeeder extends Seeder
{
    public const TOTAL = 1000;

    public function run(): void
    {
        self::makeGenerator()->generate(max(0, self::TOTAL - Advert::count()));
    }

    /** Генератор, настроенный на текущие категории и пользователей. Используется и в LoadTestSeeder. */
    public static function makeGenerator(): AdvertGenerator
    {
        $themesBySlug = [
            'lego' => 'lego',
            'nastolnye-igry' => 'games',
            'knigi' => 'books',
            'suveniry' => 'souvenirs',
            'komiksy' => 'comics',
        ];

        // Контрольные категории не трогаем: «Пустая» должна остаться пустой,
        // а в «Только отклонённые» должно быть ровно 2 объявления.
        $categoryThemes = [];
        foreach (Category::with('parent')->whereNotIn('name', ['Пустая категория', 'Только отклонённые'])->get() as $category) {
            $root = $category->parent ?? $category;
            $categoryThemes[$category->id] = $themesBySlug[$root->slug];
        }

        $authorIds = User::where('role', UserRole::User)->pluck('id')->all();
        $moderatorIds = User::where('role', UserRole::Moderator)->pluck('id')->all();

        return new AdvertGenerator($categoryThemes, $authorIds, $moderatorIds);
    }
}

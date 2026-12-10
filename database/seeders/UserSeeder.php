<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public const PASSWORD = 'Geek#2026';

    public function run(): void
    {
        // Контрольные записи. Порядок важен: ID 1–3, а пользователь с ID 5 появится среди 100 обычных.
        User::factory()->create([
            'name' => 'Модератор Главный',
            'email' => 'moderator@geek.test',
            'phone' => '+7 (700) 000-00-01',
            'password' => self::PASSWORD,
            'role' => UserRole::Moderator,
        ]);

        User::factory()->create([
            'name' => 'Обычный Пользователь',
            'email' => 'user@geek.test',
            'phone' => '+7 (700) 000-00-02',
            'password' => self::PASSWORD,
            'role' => UserRole::User,
        ]);

        // Второй модератор: он же автор объявлений для проверки правила П7.
        User::factory()->create([
            'name' => 'Модератор Второй',
            'email' => 'moderator2@geek.test',
            'phone' => '+7 (700) 000-00-03',
            'password' => self::PASSWORD,
            'role' => UserRole::Moderator,
        ]);

        User::factory()->count(100)->create();
    }
}

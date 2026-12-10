<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Нагрузочные данные: +50 000 объявлений пакетной вставкой.
 * Запуск: php artisan db:seed --class=LoadTestSeeder
 */
class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        $started = microtime(true);

        AdvertSeeder::makeGenerator()->generate(50_000);

        $this->command?->info(sprintf('LoadTestSeeder: 50 000 объявлений за %.1f с', microtime(true) - $started));
    }
}

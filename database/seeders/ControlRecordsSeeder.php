<?php

namespace Database\Seeders;

use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\AdvertStatusHistory;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Контрольные объявления, по которым преподаватель проверяет работу.
 */
class ControlRecordsSeeder extends Seeder
{
    private User $moderator;

    public function run(): void
    {
        $this->moderator = User::where('email', 'moderator@geek.test')->firstOrFail();
        $secondModerator = User::where('email', 'moderator2@geek.test')->firstOrFail();
        $user5 = User::findOrFail(5);
        $plainUser = User::where('email', 'user@geek.test')->firstOrFail();

        $city = $this->category('City', 'LEGO');
        $boardGames = $this->category('Стратегии', 'Настольные игры');
        $figures = $this->category('Фигурки', 'Сувениры');
        $declinedOnly = Category::where('name', 'Только отклонённые')->firstOrFail();

        // 1. Поиск по «100%» и «_»: эту запись надо найти буквально...
        $this->published($user5, $city, 'Скидка 100% на набор_LEGO',
            'Отдаю со скидкой, набор полностью собран и разобран обратно.', '15000.00', 2);
        // ...а эти две — не находить (сработали бы, если не экранировать % и _ в LIKE).
        $this->published($user5, $city, 'Скидка 100 тенге на набор LEGO',
            'Небольшая скидка за самовывоз.', '9900.00', 1);
        $this->published($plainUser, $city, 'Набор LEGO на 1000 деталей',
            'Большой набор, детали рассортированы по пакетам.', '25000.00', 3);

        // 2. Экранирование CSV: кавычки, точка с запятой, запятая и перенос строки.
        $this->published($plainUser, $boardGames, 'Настольная игра «Каркассон» с дополнениями',
            "Состояние: \"как новый\";\nкомплект полный, коробка есть", '18500.00', 2);

        // 3. Категория «Только отклонённые» — ровно 2 отклонённых объявления.
        foreach (['Подделка под LEGO без маркировки', 'Набор с недостающими деталями'] as $title) {
            $advert = $this->advert($plainUser, $declinedOnly, $title, 'Описание объявления.', '5000.00', AdvertStatus::Declined);
            $this->history($advert, AdvertStatus::Moderation, AdvertStatus::Declined,
                'Фотографии не соответствуют описанию товара', now()->subDays(3));
        }

        // 4. Объявление сразу с активной, истёкшей, отключённой вручную и запланированной услугами.
        $vader = $this->published($user5, $figures, 'Фигурка Дарта Вейдера, коллекционная',
            'Оригинальная фигурка, 30 см, с подставкой.', '42000.00', 4);
        $this->servicesInAllStates($vader);

        // 5. Правило П7: объявления, автор которых — модератор. Менять их статус нельзя.
        $this->advert($secondModerator, $figures, 'Набор кубиков D&D (объявление модератора)',
            'Продаю свои кубики, 7 штук.', '3500.00', AdvertStatus::Moderation, 1);
        $this->published($secondModerator, $boardGames, 'Игра «Манчкин» (объявление модератора)',
            'Базовая версия, играли пару раз.', '6000.00', 2);
    }

    private function servicesInAllStates(Advert $advert): void
    {
        $now = now();

        // Активная top и её продление (запланированная запись начинается в момент окончания).
        $topStart = $now->copy()->subDay();
        $active = $this->service($advert, ServiceType::Top, $topStart, $topStart);
        $this->service($advert, ServiceType::Top, $active->ends_at, $now->copy()->subHour());

        // Истёкшая highlight.
        $expiredStart = $now->copy()->subDays(ServiceType::Highlight->durationDays() + 10);
        $this->service($advert, ServiceType::Highlight, $expiredStart, $expiredStart);

        // Отключённая вручную urgent.
        $urgentStart = $now->copy()->subHours(5);
        $cancelled = $this->service($advert, ServiceType::Urgent, $urgentStart, $urgentStart);
        $cancelled->update([
            'cancelled_at' => $now->copy()->subHours(2),
            'cancelled_by' => $this->moderator->id,
        ]);
    }

    private function service(Advert $advert, ServiceType $type, Carbon $start, Carbon $createdAt): AdvertService
    {
        $service = new AdvertService([
            'advert_id' => $advert->id,
            'type' => $type,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addDays($type->durationDays()),
            'price' => $type->price(),
            'created_by' => $this->moderator->id,
        ]);
        $service->created_at = $createdAt;
        $service->save();

        return $service;
    }

    private function published(User $author, Category $category, string $title, string $body, string $price, int $photos): Advert
    {
        $advert = $this->advert($author, $category, $title, $body, $price, AdvertStatus::Published, $photos);
        $this->history($advert, AdvertStatus::Moderation, AdvertStatus::Published, null, $advert->published_at);

        return $advert;
    }

    private function advert(User $author, Category $category, string $title, string $body, string $price, AdvertStatus $status, int $photos = 0): Advert
    {
        $createdAt = now()->subDays(10);

        $advert = new Advert([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => $title,
            'body' => $body,
            'price' => $price,
            'views' => $status === AdvertStatus::Published ? random_int(50, 900) : 0,
            'status' => $status,
            'published_at' => $status === AdvertStatus::Published ? $createdAt->copy()->addHours(3) : null,
        ]);
        $advert->created_at = $createdAt;
        $advert->save();

        for ($i = 1; $i <= $photos; $i++) {
            $advert->photos()->create([
                'path' => 'images/demo/'.random_int(1, 12).'.svg',
                'sort_order' => $i,
            ]);
        }

        return $advert;
    }

    private function history(Advert $advert, AdvertStatus $from, AdvertStatus $to, ?string $reason, Carbon $at): void
    {
        AdvertStatusHistory::create([
            'advert_id' => $advert->id,
            'moderator_id' => $this->moderator->id,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'created_at' => $at,
        ]);
    }

    private function category(string $name, string $parentName): Category
    {
        return Category::where('name', $name)
            ->whereHas('parent', fn ($q) => $q->where('name', $parentName))
            ->firstOrFail();
    }
}

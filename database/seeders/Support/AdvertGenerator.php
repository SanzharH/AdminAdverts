<?php

namespace Database\Seeders\Support;

use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Быстрая генерация объявлений вместе с фото, историей статусов и услугами.
 *
 * Записи не создаются через Eloquent по одной: строки собираются в массивы
 * и вставляются пачками (по $chunkSize объявлений) через DB::table()->insert().
 * ID объявлений задаются явно, чтобы сразу ссылаться на них из связанных таблиц.
 */
class AdvertGenerator
{
    private const TITLES = [
        'lego' => [
            'Набор LEGO Technic', 'Набор LEGO City', 'LEGO Star Wars X-Wing', 'LEGO Ninjago Храм',
            'LEGO Creator Дом на дереве', 'LEGO Harry Potter Хогвартс', 'Минифигурки LEGO, набор',
            'LEGO Ideas Печатная машинка', 'LEGO Classic, большая коробка', 'LEGO Technic Porsche 911',
        ],
        'games' => [
            'Настольная игра «Каркассон»', 'Настольная игра «Колонизаторы»', 'Игра «Манчкин»',
            'Настольная игра «Ужас Аркхэма»', 'Игра «Билет на поезд»', 'Набор кубиков D&D',
            'Колода Magic: The Gathering', 'Настольная игра «Кодовые имена»', 'Игра «Диксит»',
            'Настольная игра «Gloomhaven»',
        ],
        'books' => [
            'Книга «Дюна»', 'Книга «Властелин колец»', 'Манга «Атака титанов», том 3',
            'Книга «Автостопом по Галактике»', 'Книга «Основание»', 'Манга «Ван-Пис», том 1',
            'Книга «Игра престолов»', 'Книга «Ведьмак. Последнее желание»', 'Артбук Studio Ghibli',
            'Книга «Нейромант»',
        ],
        'souvenirs' => [
            'Кружка с логотипом Хогвартса', 'Фигурка Funko Pop Бэтмен', 'Брелок Пикачу',
            'Постер «Звёздные войны»', 'Фигурка Дарта Вейдера', 'Шарф Гриффиндора',
            'Световой меч, реплика', 'Фигурка Гэндальфа', 'Кружка «Доктор Кто»', 'Постер «Бегущий по лезвию»',
        ],
        'comics' => [
            'Комикс «Человек-паук» #1', 'Комикс «Бэтмен: Год первый»', 'Комикс «Хранители»',
            'Комикс «Сэндмен», том 1', 'Комикс «Люди Икс»', 'Комикс «Мстители»',
            'Комикс «Хеллбой»', 'Комикс «Чёрная пантера»', 'Комикс «Флэш»', 'Комикс «Дэдпул»',
        ],
    ];

    private const TITLE_SUFFIXES = [
        '', '', ', новый', ', б/у', ', в коробке', ', коллекционный', ', редкий', ', полный комплект',
    ];

    private const SENTENCES = [
        'Продаю в отличном состоянии.', 'Все детали на месте, проверял сам.', 'Коробка немного помята.',
        'Собирал один раз, потом стоял на полке.', 'Возможен обмен на другие наборы.', 'Торг уместен.',
        'Самовывоз из центра города.', 'Отправлю по Казахстану.', 'Инструкция в комплекте.',
        'Без коробки, но в хорошем состоянии.', 'Подойдёт для коллекции.', 'Есть небольшие потёртости.',
        'Покупал в официальном магазине.', 'Отдам вместе с подставкой.', 'Звоните в любое время.',
    ];

    private const DECLINE_REASONS = [
        'Фотографии не соответствуют описанию товара',
        'Запрещённый товар или контрафактная продукция',
        'В описании указаны контакты в обход платформы',
        'Цена явно не соответствует рынку, похоже на мошенничество',
        'Дубликат уже опубликованного объявления',
    ];

    private const PHOTO_COUNT = 12;

    /**
     * @param  array<int, string>  $categoryThemes  category_id => тема (ключ TITLES)
     * @param  list<int>  $authorIds
     * @param  list<int>  $moderatorIds
     */
    public function __construct(
        private readonly array $categoryThemes,
        private readonly array $authorIds,
        private readonly array $moderatorIds,
    ) {}

    public function generate(int $count, int $chunkSize = 1000): void
    {
        $nextId = (int) DB::table('adverts')->max('id') + 1;
        $now = Carbon::now('UTC');
        $categoryIds = array_keys($this->categoryThemes);

        $adverts = $photos = $history = $services = [];

        for ($i = 0; $i < $count; $i++) {
            $id = $nextId++;
            $categoryId = $categoryIds[array_rand($categoryIds)];
            $createdAt = $now->copy()->subSeconds(mt_rand(3600, 180 * 86400));

            $roll = mt_rand(1, 100);
            $status = match (true) {
                $roll <= 55 => AdvertStatus::Published,
                $roll <= 80 => AdvertStatus::Moderation,
                default => AdvertStatus::Declined,
            };

            // Отклонённое могло быть сначала опубликовано (published → declined).
            $wasPublished = $status === AdvertStatus::Published
                || ($status === AdvertStatus::Declined && mt_rand(1, 100) <= 40);

            $publishedAt = $wasPublished ? $this->between($createdAt, $now, 48 * 3600) : null;
            $updatedAt = $publishedAt ?? $createdAt;

            // История статусов.
            if ($wasPublished) {
                $history[] = $this->historyRow($id, AdvertStatus::Moderation, AdvertStatus::Published, null, $publishedAt);
            }
            if ($status === AdvertStatus::Declined) {
                $from = $wasPublished ? AdvertStatus::Published : AdvertStatus::Moderation;
                $declinedAt = $this->between($publishedAt ?? $createdAt, $now, 72 * 3600);
                $history[] = $this->historyRow($id, $from, AdvertStatus::Declined, $this->pick(self::DECLINE_REASONS), $declinedAt);
                $updatedAt = $declinedAt;
            }

            $adverts[] = [
                'id' => $id,
                'user_id' => $this->authorIds[array_rand($this->authorIds)],
                'category_id' => $categoryId,
                'title' => $this->title($this->categoryThemes[$categoryId]),
                'body' => $this->body(),
                'price' => $this->price(),
                'views' => $wasPublished ? (int) (mt_rand(0, 70) ** 2) : 0,
                'status' => $status->value,
                'published_at' => $publishedAt?->toDateTimeString(),
                'created_at' => $createdAt->toDateTimeString(),
                'updated_at' => $updatedAt->toDateTimeString(),
            ];

            // Фото: у части объявлений их нет. Вставляем в перемешанном порядке,
            // чтобы порядок id не совпадал с sort_order.
            $photoCount = mt_rand(1, 100) <= 15 ? 0 : mt_rand(1, 5);
            $orders = range(1, $photoCount);
            shuffle($orders);
            foreach ($orders as $order) {
                $photos[] = [
                    'advert_id' => $id,
                    'path' => 'images/demo/'.mt_rand(1, self::PHOTO_COUNT).'.svg',
                    'sort_order' => $order,
                    'created_at' => $createdAt->toDateTimeString(),
                    'updated_at' => $createdAt->toDateTimeString(),
                ];
            }

            if ($status === AdvertStatus::Published && mt_rand(1, 100) <= 25) {
                array_push($services, ...$this->servicesFor($id, $now));
            }

            if (count($adverts) >= $chunkSize) {
                $this->flush($adverts, $photos, $history, $services);
            }
        }

        $this->flush($adverts, $photos, $history, $services);
    }

    /** Услуги во всех состояниях: активные, продлённые (запланированные), истёкшие, отключённые. */
    private function servicesFor(int $advertId, Carbon $now): array
    {
        $types = ServiceType::cases();
        shuffle($types);
        $rows = [];

        foreach (array_slice($types, 0, mt_rand(1, 2)) as $type) {
            $days = $type->durationDays();
            $moderator = $this->pick($this->moderatorIds);

            switch ($this->pick(['active', 'active', 'extended', 'expired', 'cancelled'])) {
                case 'active':
                    $start = $now->copy()->subSeconds(mt_rand(60, $days * 86400 - 60));
                    $rows[] = $this->serviceRow($advertId, $type, $start, $moderator, $start);
                    break;

                case 'extended':
                    $start = $now->copy()->subSeconds(mt_rand(60, $days * 86400 - 60));
                    $rows[] = $this->serviceRow($advertId, $type, $start, $moderator, $start);
                    // Продление: новая запись начинается в момент окончания предыдущей.
                    $rows[] = $this->serviceRow($advertId, $type, $start->copy()->addDays($days), $moderator, $now->copy()->subMinutes(mt_rand(1, 600)));
                    break;

                case 'expired':
                    $start = $now->copy()->subDays($days + mt_rand(1, 60));
                    $rows[] = $this->serviceRow($advertId, $type, $start, $moderator, $start);
                    break;

                case 'cancelled':
                    $start = $now->copy()->subSeconds(mt_rand(3600, $days * 86400 - 60));
                    $row = $this->serviceRow($advertId, $type, $start, $moderator, $start);
                    $row['cancelled_at'] = $this->between($start, $now, $days * 86400)->toDateTimeString();
                    $row['cancelled_by'] = $this->pick($this->moderatorIds);
                    $rows[] = $row;
                    break;
            }
        }

        return $rows;
    }

    private function serviceRow(int $advertId, ServiceType $type, Carbon $start, int $moderatorId, Carbon $createdAt): array
    {
        return [
            'advert_id' => $advertId,
            'type' => $type->value,
            'starts_at' => $start->toDateTimeString(),
            'ends_at' => $start->copy()->addDays($type->durationDays())->toDateTimeString(),
            'price' => $type->price(),
            'created_by' => $moderatorId,
            'cancelled_at' => null,
            'cancelled_by' => null,
            'created_at' => $createdAt->toDateTimeString(),
            'updated_at' => $createdAt->toDateTimeString(),
        ];
    }

    private function historyRow(int $advertId, AdvertStatus $from, AdvertStatus $to, ?string $reason, Carbon $at): array
    {
        return [
            'advert_id' => $advertId,
            'moderator_id' => $this->pick($this->moderatorIds),
            'from_status' => $from->value,
            'to_status' => $to->value,
            'reason' => $reason,
            'created_at' => $at->toDateTimeString(),
        ];
    }

    private function flush(array &$adverts, array &$photos, array &$history, array &$services): void
    {
        foreach (['adverts' => &$adverts, 'advert_photos' => &$photos, 'advert_status_history' => &$history, 'advert_services' => &$services] as $table => &$rows) {
            foreach (array_chunk($rows, 1000) as $chunk) {
                DB::table($table)->insert($chunk);
            }
            $rows = [];
        }
    }

    /** Случайный момент между $from и min($from + $maxSeconds, $to). */
    private function between(Carbon $from, Carbon $to, int $maxSeconds): Carbon
    {
        $limit = min($maxSeconds, max(1, $to->getTimestamp() - $from->getTimestamp()));

        return $from->copy()->addSeconds(mt_rand(1, $limit));
    }

    private function title(string $theme): string
    {
        return $this->pick(self::TITLES[$theme]).$this->pick(self::TITLE_SUFFIXES);
    }

    private function body(): string
    {
        $keys = (array) array_rand(self::SENTENCES, mt_rand(2, 4));

        return implode(' ', array_map(fn ($k) => self::SENTENCES[$k], $keys));
    }

    private function price(): string
    {
        // Иногда бесплатно, обычно от 500 до 300 000 тенге.
        return mt_rand(1, 100) <= 2 ? '0.00' : number_format(mt_rand(5, 3000) * 100, 2, '.', '');
    }

    private function pick(array $items): mixed
    {
        return $items[array_rand($items)];
    }
}

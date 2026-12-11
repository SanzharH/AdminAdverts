<?php

namespace Tests\Feature;

use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\User;
use App\Queries\AdvertListQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdvertExportTest extends TestCase
{
    use RefreshDatabase;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->moderator = User::factory()->moderator()->create();
        $this->actingAs($this->moderator);
    }

    /** @return list<list<string>> строки CSV без BOM */
    private function parseCsv(string $content): array
    {
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content, 'файл начинается с UTF-8 BOM');

        $handle = fopen('php://memory', 'r+');
        fwrite($handle, substr($content, 3));
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $rows[] = $row;
        }

        return $rows;
    }

    public function test_csv_has_bom_header_and_correctly_quoted_fields(): void
    {
        $this->travelTo(Carbon::parse('2026-03-15 20:30:00', 'UTC')); // в Алматы уже 16.03, 01:30

        $parent = Category::factory()->create(['name' => 'Настольные игры']);
        $category = Category::factory()->childOf($parent)->create(['name' => 'Стратегии']);
        $author = User::factory()->create(['phone' => '77011234567', 'email' => 'seller@example.com']);
        $advert = Advert::factory()->published()->for($category)->for($author, 'author')->create([
            'title' => 'Каркассон, «Король и разбойник»',
            'body' => "Состояние \"как новый\", всё на месте.\nВторая строка",
            'price' => '12500.50',
            'published_at' => now(),
        ]);
        AdvertService::factory()->for($advert)->ofType(ServiceType::Urgent)->create();
        AdvertService::factory()->for($advert)->ofType(ServiceType::Top)->create();

        $response = $this->get(route('adverts.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString(
            'export_adverts_2026-03-16_01-30.csv',
            $response->headers->get('Content-Disposition'),
            'имя файла — по времени Алматы',
        );

        $content = $response->streamedContent();
        // Кавычки внутри поля удваиваются, поле с запятой/переносом берётся в кавычки.
        $this->assertStringContainsString('"Состояние ""как новый"", всё на месте.'."\nВторая строка\"", $content);

        $rows = $this->parseCsv($content);
        $this->assertCount(2, $rows);
        $this->assertSame('ID', $rows[0][0]);
        $this->assertSame([
            (string) $advert->id,
            'Каркассон, «Король и разбойник»',
            'Настольные игры / Стратегии',
            '12500.50',
            'Опубликовано',
            '+7 (701) 123-45-67',
            'seller@example.com',
            "Состояние \"как новый\", всё на месте.\nВторая строка",
            '16.03.2026',
            'top urgent',
        ], $rows[1]);
    }

    public function test_export_uses_same_filters_and_order_as_list(): void
    {
        $category = Category::factory()->create();
        Advert::factory()->published()->for($category)->create(['price' => 300]);
        Advert::factory()->published()->for($category)->create(['price' => 100]);
        Advert::factory()->published()->for($category)->create(['price' => 200]);
        Advert::factory()->onModeration()->for($category)->create(['price' => 50]);   // не тот статус
        Advert::factory()->published()->create(['price' => 150]);                     // другая категория

        $query = ['status' => ['published'], 'category_id' => $category->id, 'sort' => 'price_asc'];

        $listIds = $this->get(route('adverts.index', $query))->viewData('adverts')->pluck('id')->all();
        $rows = $this->parseCsv($this->get(route('adverts.export', $query))->streamedContent());
        $csvIds = array_map('intval', array_column(array_slice($rows, 1), 0));

        $this->assertCount(3, $csvIds);
        $this->assertSame($listIds, $csvIds);
    }

    public function test_chunked_reading_keeps_order_with_equal_values(): void
    {
        // 7 объявлений с одинаковыми ценами при порции в 2 строки: граница порций
        // приходится на одинаковые значения, строки не должны теряться или повторяться.
        foreach ([100, 100, 100, 200, 200, 100, 300] as $price) {
            Advert::factory()->published()->create(['price' => $price]);
        }

        $listQuery = app(AdvertListQuery::class);

        foreach (array_keys(AdvertListQuery::SORTS) as $sort) {
            $expected = $listQuery->build(['sort' => $sort])->pluck('adverts.id')->all();
            $actual = $listQuery->lazyInOrder(['sort' => $sort], chunkSize: 2)->pluck('id')->all();

            $this->assertSame($expected, $actual, "сортировка {$sort}");
        }
    }

    public function test_export_is_logged(): void
    {
        Advert::factory()->published()->count(3)->create();
        Advert::factory()->onModeration()->count(2)->create();

        $this->get(route('adverts.export', ['status' => ['published'], 'price_from' => 'abc']))->streamedContent();

        $log = ExportLog::query()->where('user_id', $this->moderator->id)->sole();
        $this->assertSame(3, $log->rows_count);
        // Сохраняются только применённые (корректные) фильтры.
        $this->assertSame(['status' => ['published']], $log->filters);
    }

    public function test_list_page_has_export_link_with_current_filters(): void
    {
        $this->get(route('adverts.index', ['status' => ['declined'], 'sort' => 'price_desc']))
            ->assertOk()
            ->assertSee(e(route('adverts.export', ['status' => ['declined'], 'sort' => 'price_desc'])), false);
    }
}

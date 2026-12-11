<?php

namespace Tests\Feature;

use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CountsQueries;
use Tests\TestCase;

class AdvertListTest extends TestCase
{
    use CountsQueries, RefreshDatabase;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->moderator = User::factory()->moderator()->create();
        $this->actingAs($this->moderator);
    }

    /** ID объявлений на странице списка с указанными параметрами. */
    private function listIds(array $params = []): array
    {
        return $this->get(route('adverts.index', $params))
            ->assertOk()
            ->viewData('adverts')
            ->pluck('id')
            ->all();
    }

    public function test_search_100_percent_finds_only_literal_match(): void
    {
        $exact = Advert::factory()->create(['title' => 'Скидка 100% на набор_LEGO']);
        Advert::factory()->create(['title' => 'Скидка 100 тенге на набор LEGO']);
        Advert::factory()->create(['title' => 'Набор LEGO на 1000 деталей']);

        $this->assertSame([$exact->id], $this->listIds(['q' => '100%']));
        $this->assertSame([$exact->id], $this->listIds(['q' => 'набор_lego']));
    }

    public function test_each_word_must_match_some_field(): void
    {
        $author = User::factory()->create(['name' => 'Пётр Коллекционер']);
        $root = Category::factory()->create(['name' => 'LEGO']);
        $technic = Category::factory()->childOf($root)->create(['name' => 'Technic']);

        // «lego» — в родительской категории, «коллекционер» — в имени автора.
        $match = Advert::factory()->for($technic)->for($author, 'author')->create(['title' => 'Porsche 911']);
        Advert::factory()->for($technic)->create(['title' => 'Porsche 911']);

        $this->assertSame([$match->id], $this->listIds(['q' => 'LEGO коллекционер']));
    }

    public function test_root_category_includes_subcategories(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();
        $other = Category::factory()->create();

        $inRoot = Advert::factory()->for($root)->create();
        $inChild = Advert::factory()->for($child)->create();
        Advert::factory()->for($other)->create();

        $ids = $this->listIds(['category_id' => $root->id]);
        sort($ids);
        $this->assertSame([$inRoot->id, $inChild->id], $ids);

        $this->assertSame([$inChild->id], $this->listIds(['category_id' => $child->id]));
    }

    public function test_filters_are_combined_with_and(): void
    {
        $hit = Advert::factory()->published()->create(['price' => '5000.00']);
        Advert::factory()->published()->create(['price' => '50000.00']);
        Advert::factory()->onModeration()->create(['price' => '5000.00']);
        $declined = Advert::factory()->declined()->create(['price' => '4000.00']);

        $ids = $this->listIds([
            'status' => [AdvertStatus::Published->value, AdvertStatus::Declined->value],
            'price_from' => 1000,
            'price_to' => 10000,
        ]);
        sort($ids);

        $this->assertSame([$hit->id, $declined->id], $ids);
    }

    public function test_created_date_range_uses_almaty_days(): void
    {
        // 2026-03-10 23:30 по Алматы (UTC+5) = 2026-03-10 18:30 UTC.
        $late = Advert::factory()->create();
        $late->forceFill(['created_at' => '2026-03-10 18:30:00'])->save();
        // 2026-03-11 00:30 по Алматы = 2026-03-10 19:30 UTC — уже следующий день.
        $nextDay = Advert::factory()->create();
        $nextDay->forceFill(['created_at' => '2026-03-10 19:30:00'])->save();

        $this->assertSame([$late->id], $this->listIds(['created_from' => '2026-03-10', 'created_to' => '2026-03-10']));
    }

    public function test_only_with_active_services_and_badges(): void
    {
        $withActive = Advert::factory()->published()->create();
        AdvertService::factory()->for($withActive)->ofType(ServiceType::Top)->create();

        $withExpired = Advert::factory()->published()->create();
        AdvertService::factory()->for($withExpired)->ofType(ServiceType::Urgent)->expired()->create();

        $withCancelled = Advert::factory()->published()->create();
        AdvertService::factory()->for($withCancelled)->ofType(ServiceType::Highlight)->cancelled($this->moderator)->create();

        $this->assertSame([$withActive->id], $this->listIds(['with_services' => '1']));

        $rows = $this->get(route('adverts.index'))->viewData('adverts')->keyBy('id');
        $this->assertSame([ServiceType::Top], $rows[$withActive->id]->active_service_types);
        $this->assertSame([], $rows[$withExpired->id]->active_service_types);
        $this->assertSame([], $rows[$withCancelled->id]->active_service_types);
    }

    public function test_sort_by_price_is_stable_by_id(): void
    {
        $a = Advert::factory()->create(['price' => '100.00']);
        $b = Advert::factory()->create(['price' => '100.00']);
        $c = Advert::factory()->create(['price' => '50.00']);

        $this->assertSame([$c->id, $a->id, $b->id], $this->listIds(['sort' => 'price_asc']));
        $this->assertSame([$b->id, $a->id, $c->id], $this->listIds(['sort' => 'price_desc']));
    }

    public function test_invalid_filter_values_do_not_cause_500(): void
    {
        Advert::factory()->count(2)->create();

        $response = $this->get(route('adverts.index', [
            'status' => 'foo',
            'price_from' => 'abc',
            'created_from' => '2026-02-31',
            'category_id' => 'x',
            'sort' => 'hack',
            'q' => ['array'],
        ]));

        $response->assertOk();
        $this->assertCount(2, $response->viewData('adverts'));
        $this->assertNotEmpty($response->viewData('invalidFilters'));
    }

    public function test_list_uses_at_most_8_queries_regardless_of_rows(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();

        Advert::factory()->published()->count(20)->for($child)->create()->each(function (Advert $advert) {
            $advert->photos()->create(['path' => 'images/demo/1.svg', 'sort_order' => 2]);
            $advert->photos()->create(['path' => 'images/demo/2.svg', 'sort_order' => 1]);
            AdvertService::factory()->for($advert)->ofType(ServiceType::Top)->create();
        });

        $queries = $this->countQueries(fn () => $this->get(route('adverts.index', [
            'status' => ['published'], 'category_id' => $root->id, 'q' => 'а', 'with_services' => '1',
        ]))->assertOk());

        $this->assertLessThanOrEqual(8, $queries);
    }

    public function test_thumbnail_is_first_photo_by_sort_order(): void
    {
        $advert = Advert::factory()->create();
        $advert->photos()->create(['path' => 'images/demo/second.svg', 'sort_order' => 2]);
        $advert->photos()->create(['path' => 'images/demo/first.svg', 'sort_order' => 1]);

        $row = $this->get(route('adverts.index'))->viewData('adverts')->first();

        $this->assertSame('images/demo/first.svg', $row->first_photo_path);
    }
}

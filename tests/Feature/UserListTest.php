<?php

namespace Tests\Feature;

use App\Models\Advert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CountsQueries;
use Tests\TestCase;

class UserListTest extends TestCase
{
    use CountsQueries, RefreshDatabase;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->moderator = User::factory()->moderator()->create();
        $this->actingAs($this->moderator);
    }

    /** ID найденных пользователей на странице. */
    private function search(string $q): array
    {
        return $this->get(route('users.index', ['q' => $q]))
            ->assertOk()
            ->viewData('users')
            ->pluck('id')
            ->all();
    }

    /** Автоинкремент между тестами не сбрасывается, поэтому ID 5 создаём явно. */
    private function userWithId5(): User
    {
        return User::find(5) ?? User::factory()->create(['id' => 5]);
    }

    public function test_search_5abc_does_not_find_user_with_id_5(): void
    {
        $this->userWithId5();

        $this->assertSame([], $this->search('5abc'));
        $this->assertSame([5], $this->search('5'));
    }

    public static function phoneFormats(): array
    {
        return [['+7 (701) 555-44-33'], ['8 701 555 44 33'], ['87015554433'], ['7015554433']];
    }

    #[DataProvider('phoneFormats')]
    public function test_search_by_phone_in_any_format(string $phone): void
    {
        $user = User::factory()->create(['phone' => '77015554433']);
        User::factory()->count(3)->create();

        $this->assertSame([$user->id], $this->search($phone));
    }

    public function test_search_by_email_is_case_insensitive_and_exact(): void
    {
        $user = User::factory()->create(['email' => 'gamer@geek.test']);
        User::factory()->create(['email' => 'pro.gamer@geek.test']);

        $this->assertSame([$user->id], $this->search('  GAMER@Geek.test '));
        $this->assertSame([], $this->search('gamer@geek'));
    }

    public function test_sort_by_published_adverts_count_both_directions(): void
    {
        $none = User::factory()->create();
        $two = User::factory()->create();
        $one = User::factory()->create();
        Advert::factory()->published()->count(2)->for($two, 'author')->create();
        Advert::factory()->published()->for($one, 'author')->create();
        // Неопубликованные не считаются.
        Advert::factory()->onModeration()->count(5)->for($none, 'author')->create();

        $desc = $this->get(route('users.index', ['sort' => 'published_desc']))->viewData('users');
        $this->assertSame([$two->id, $one->id], $desc->take(2)->pluck('id')->all());
        $this->assertSame(2, $desc->first()->published_adverts_count);

        $asc = $this->get(route('users.index', ['sort' => 'published_asc']))->viewData('users');
        $this->assertSame([$two->id, $one->id], $asc->reverse()->take(2)->pluck('id')->values()->all());
    }

    public function test_invalid_sort_is_ignored_without_error(): void
    {
        $this->get(route('users.index', ['sort' => 'DROP TABLE', 'q' => ['array']]))->assertOk();
    }

    public function test_user_card_by_non_numeric_id_is_404(): void
    {
        $this->userWithId5();

        $this->get('/users/5abc')->assertNotFound();
        $this->get('/users/5')->assertOk();
    }

    public function test_user_list_query_count_does_not_depend_on_rows(): void
    {
        $authors = User::factory()->count(30)->create();
        foreach ($authors as $author) {
            Advert::factory()->published()->for($author, 'author')->create();
        }

        $queries = $this->countQueries(fn () => $this->get(route('users.index'))->assertOk());

        $this->assertLessThanOrEqual(8, $queries);
    }
}

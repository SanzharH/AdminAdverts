<?php

namespace Tests\Feature;

use App\Models\Advert;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->moderator = User::factory()->moderator()->create();
        $this->actingAs($this->moderator);
    }

    public function test_slug_is_transliterated_and_gets_suffix_on_collision(): void
    {
        $lego = Category::factory()->create(['name' => 'LEGO']);
        $games = Category::factory()->create(['name' => 'Игры']);

        $this->post(route('categories.store'), ['name' => 'Аксессуары', 'parent_id' => $lego->id])->assertRedirect();
        $this->post(route('categories.store'), ['name' => 'Аксессуары', 'parent_id' => $games->id])->assertRedirect();
        $this->post(route('categories.store'), ['name' => 'Аксессуары'])->assertRedirect();

        $this->assertSame(
            ['aksessuary', 'aksessuary-2', 'aksessuary-3'],
            Category::where('name', 'Аксессуары')->orderBy('id')->pluck('slug')->all(),
        );
    }

    public function test_slug_does_not_change_on_rename(): void
    {
        $this->post(route('categories.store'), ['name' => 'Настольные игры']);
        $category = Category::where('name', 'Настольные игры')->firstOrFail();

        $this->put(route('categories.update', $category), ['name' => 'Настолки'])->assertRedirect();

        $this->assertSame('nastolnye-igry', $category->fresh()->slug);
        $this->assertSame('Настолки', $category->fresh()->name);
    }

    public function test_name_is_unique_within_parent_only(): void
    {
        $lego = Category::factory()->create();
        Category::factory()->childOf($lego)->create(['name' => 'Аксессуары']);

        $this->post(route('categories.store'), ['name' => 'Аксессуары', 'parent_id' => $lego->id])
            ->assertSessionHasErrors('name');

        $other = Category::factory()->create();
        $this->post(route('categories.store'), ['name' => 'Аксессуары', 'parent_id' => $other->id])
            ->assertSessionHasNoErrors();
    }

    public function test_subcategory_cannot_be_parent(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();

        $this->post(route('categories.store'), ['name' => 'Третий уровень', 'parent_id' => $child->id])
            ->assertSessionHasErrors('parent_id');

        $this->assertDatabaseMissing('categories', ['name' => 'Третий уровень']);
    }

    public function test_category_with_children_cannot_be_moved(): void
    {
        $root = Category::factory()->create();
        Category::factory()->childOf($root)->create();
        $otherRoot = Category::factory()->create();

        $this->put(route('categories.update', $root), ['name' => $root->name, 'parent_id' => $otherRoot->id])
            ->assertSessionHasErrors('parent_id');

        $this->assertNull($root->fresh()->parent_id);
    }

    public function test_cannot_delete_category_with_adverts(): void
    {
        $category = Category::factory()->create();
        Advert::factory()->count(2)->declined()->for($category)->create();

        $this->delete(route('categories.destroy', $category))
            ->assertSessionHas('error', fn (string $msg) => str_contains($msg, 'Нельзя удалить: привязано 2 объявления'));

        $this->assertModelExists($category);
    }

    public function test_cannot_delete_category_with_children(): void
    {
        $root = Category::factory()->create();
        Category::factory()->childOf($root)->count(3)->create();

        $this->delete(route('categories.destroy', $root))
            ->assertSessionHas('error', fn (string $msg) => str_contains($msg, 'Нельзя удалить: есть 3 подкатегории'));

        $this->assertModelExists($root);
    }

    public function test_empty_category_is_deleted(): void
    {
        $category = Category::factory()->create();

        $this->delete(route('categories.destroy', $category))->assertSessionHas('success');

        $this->assertModelMissing($category);
    }

    public function test_database_restricts_deletion_bypassing_interface(): void
    {
        $category = Category::factory()->create();
        Advert::factory()->for($category)->create();

        $this->expectException(QueryException::class);
        Category::query()->whereKey($category->id)->delete();
    }

    public function test_root_counters_include_subcategories(): void
    {
        $root = Category::factory()->create(['name' => 'LEGO']);
        $child = Category::factory()->childOf($root)->create();
        Advert::factory()->published()->for($root)->create();
        Advert::factory()->published()->for($child)->count(2)->create();
        Advert::factory()->onModeration()->for($child)->create();

        $roots = $this->get(route('categories.index'))->assertOk()->viewData('roots');
        $loaded = $roots->firstWhere('id', $root->id);

        $this->assertSame(3, $loaded->tree_published);
        $this->assertSame(4, $loaded->tree_total);
    }
}

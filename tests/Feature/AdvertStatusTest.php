<?php

namespace Tests\Feature;

use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\User;
use App\Services\AdvertStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvertStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->moderator = User::factory()->moderator()->create();
        $this->actingAs($this->moderator);
    }

    private function changeStatus(Advert $advert, AdvertStatus $to, ?AdvertStatus $expected = null, ?string $reason = null)
    {
        return $this->postJson(route('adverts.status', $advert), [
            'to' => $to->value,
            'expected_status' => ($expected ?? $advert->status)->value,
            'reason' => $reason,
        ]);
    }

    public function test_moderation_to_published_sets_published_at_and_writes_history(): void
    {
        $advert = Advert::factory()->onModeration()->create();

        $this->changeStatus($advert, AdvertStatus::Published)->assertRedirect(route('adverts.show', $advert));

        $advert->refresh();
        $this->assertSame(AdvertStatus::Published, $advert->status);
        $this->assertNotNull($advert->published_at);
        $this->assertDatabaseHas('advert_status_history', [
            'advert_id' => $advert->id,
            'moderator_id' => $this->moderator->id,
            'from_status' => 'moderation',
            'to_status' => 'published',
        ]);
    }

    public function test_forbidden_transition_returns_422_and_status_is_unchanged(): void
    {
        $advert = Advert::factory()->declined()->create();

        $this->changeStatus($advert, AdvertStatus::Published)
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertSame(AdvertStatus::Declined, $advert->fresh()->status);
        $this->assertDatabaseCount('advert_status_history', 0);
    }

    public function test_decline_requires_reason_of_at_least_10_chars(): void
    {
        $advert = Advert::factory()->onModeration()->create();

        $this->changeStatus($advert, AdvertStatus::Declined, reason: 'коротко')
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->changeStatus($advert, AdvertStatus::Declined, reason: 'Фото не соответствуют описанию')
            ->assertRedirect();

        $this->assertSame(AdvertStatus::Declined, $advert->fresh()->status);
        $this->assertDatabaseHas('advert_status_history', ['reason' => 'Фото не соответствуют описанию']);
    }

    public function test_change_is_rejected_if_another_moderator_already_changed_status(): void
    {
        $advert = Advert::factory()->onModeration()->create();

        // Пока первый модератор смотрел страницу (статус moderation), второй опубликовал объявление.
        $other = User::factory()->moderator()->create();
        app(AdvertStatusService::class)->change($advert, AdvertStatus::Published, AdvertStatus::Moderation, null, $other);

        // Первый пытается отклонить, передавая статус, который видел при открытии.
        $this->changeStatus($advert, AdvertStatus::Declined, AdvertStatus::Moderation, 'Причина отклонения тут')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status' => AdvertStatusService::CONFLICT_MESSAGE]);

        $this->assertSame(AdvertStatus::Published, $advert->fresh()->status);
        $this->assertDatabaseCount('advert_status_history', 1);
    }

    public function test_published_to_declined_cancels_active_and_scheduled_services(): void
    {
        $advert = Advert::factory()->published()->create();
        $active = AdvertService::factory()->for($advert)->ofType(ServiceType::Top)->create();
        $scheduled = AdvertService::factory()->for($advert)->ofType(ServiceType::Top)->scheduled()->create();
        $expired = AdvertService::factory()->for($advert)->ofType(ServiceType::Urgent)->expired()->create();

        $this->changeStatus($advert, AdvertStatus::Declined, reason: 'Снято с публикации по жалобе')->assertRedirect();

        $this->assertNotNull($active->fresh()->cancelled_at);
        $this->assertSame($this->moderator->id, $active->fresh()->cancelled_by);
        $this->assertNotNull($scheduled->fresh()->cancelled_at);
        // Истёкшую не трогаем — она и так не действует.
        $this->assertNull($expired->fresh()->cancelled_at);
        $this->assertSame(0, AdvertService::active()->count());
    }

    public function test_moderator_cannot_change_status_of_advert_by_moderator(): void
    {
        $authorModerator = User::factory()->moderator()->create();
        $advert = Advert::factory()->onModeration()->for($authorModerator, 'author')->create();

        $this->changeStatus($advert, AdvertStatus::Published)->assertForbidden();
        $this->assertSame(AdvertStatus::Moderation, $advert->fresh()->status);

        // На странице кнопки недоступны и есть подсказка.
        $this->get(route('adverts.show', $advert))
            ->assertOk()
            ->assertSee('менять статус таких объявлений нельзя')
            ->assertSee('disabled', false);
    }

    public function test_show_page_lists_only_allowed_transitions(): void
    {
        $published = Advert::factory()->published()->create();

        $this->get(route('adverts.show', $published))
            ->assertOk()
            ->assertSee('Отклонить')
            ->assertDontSee('>Опубликовать<', false);
    }
}

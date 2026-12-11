<?php

namespace Tests\Feature;

use App\Enums\ServiceState;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaidServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->moderator = User::factory()->moderator()->create();
        $this->actingAs($this->moderator);
        $this->freezeSecond();
    }

    private function connect(Advert $advert, ServiceType $type)
    {
        return $this->post(route('adverts.services.store', $advert), ['type' => $type->value]);
    }

    public function test_service_starts_now_with_price_from_tariff(): void
    {
        $advert = Advert::factory()->published()->create();

        $this->connect($advert, ServiceType::Top)->assertSessionHasNoErrors();

        $service = $advert->services()->sole();
        $this->assertTrue($service->starts_at->equalTo(now()));
        $this->assertTrue($service->ends_at->equalTo(now()->addDays(5)));
        $this->assertSame('1000.00', $service->price);
        $this->assertSame($this->moderator->id, $service->created_by);
    }

    public function test_same_type_is_extended_not_overlapped(): void
    {
        $advert = Advert::factory()->published()->create();

        $this->connect($advert, ServiceType::Top);
        $this->connect($advert, ServiceType::Top);
        $this->connect($advert, ServiceType::Top);

        $services = $advert->services()->orderBy('starts_at')->get();
        $this->assertCount(3, $services);
        // Каждая следующая начинается ровно в момент окончания предыдущей.
        $this->assertTrue($services[1]->starts_at->equalTo($services[0]->ends_at));
        $this->assertTrue($services[2]->starts_at->equalTo($services[1]->ends_at));
        // Активна в каждый момент только одна.
        $this->assertSame(1, AdvertService::active()->count());
        $this->assertSame(ServiceState::Scheduled, $services[2]->state());

        // Другой тип не продлевает top, а начинается сейчас.
        $this->connect($advert, ServiceType::Urgent);
        $this->assertTrue($advert->services()->where('type', 'urgent')->sole()->starts_at->equalTo(now()));
    }

    public function test_tariff_change_does_not_affect_existing_services(): void
    {
        $advert = Advert::factory()->published()->create();
        $this->connect($advert, ServiceType::Highlight);

        config(['adverts.services.highlight.price' => '9999.00']);

        $this->assertSame('1200.00', $advert->services()->sole()->price);
    }

    public function test_cannot_connect_service_to_unpublished_advert(): void
    {
        $advert = Advert::factory()->onModeration()->create();

        $this->connect($advert, ServiceType::Top)->assertSessionHasErrors('type');

        $this->assertSame(0, $advert->services()->count());
    }

    public function test_cancel_keeps_record_and_cancels_scheduled_of_same_type(): void
    {
        $advert = Advert::factory()->published()->create();
        $this->connect($advert, ServiceType::Top);
        $this->connect($advert, ServiceType::Top); // запланированное продление
        $this->connect($advert, ServiceType::Urgent);

        $active = $advert->services()->where('type', 'top')->orderBy('starts_at')->first();

        $this->post(route('adverts.services.cancel', [$advert, $active]))->assertSessionHasNoErrors();

        $top = $advert->services()->where('type', 'top')->get();
        $this->assertCount(2, $top, 'записи не удаляются');
        $this->assertTrue($top->every(fn ($s) => $s->state() === ServiceState::Cancelled));
        $this->assertTrue($top->every(fn ($s) => $s->cancelled_by === $this->moderator->id));
        // Услуга другого типа не затронута.
        $this->assertSame(ServiceState::Active, $advert->services()->where('type', 'urgent')->sole()->state());
    }

    public function test_cannot_cancel_service_of_another_advert(): void
    {
        $advert = Advert::factory()->published()->create();
        $foreign = AdvertService::factory()->create();

        $this->post(route('adverts.services.cancel', [$advert, $foreign]))->assertNotFound();

        $this->assertNull($foreign->fresh()->cancelled_at);
    }
}

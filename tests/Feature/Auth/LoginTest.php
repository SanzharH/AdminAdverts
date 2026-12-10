<?php

namespace Tests\Feature\Auth;

use App\Actions\Auth\LoginModerator;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Secret#123';

    private function moderator(): User
    {
        return User::factory()->moderator()->create([
            'phone' => '77011234567',
            'email' => 'boss@geek.test',
            'password' => self::PASSWORD,
        ]);
    }

    public static function phoneFormats(): array
    {
        return [
            'международный со скобками' => ['+7 (701) 123-45-67'],
            'через восьмёрку с пробелами' => ['8 701 123 45 67'],
            'через восьмёрку слитно' => ['87011234567'],
            'десять цифр' => ['7011234567'],
        ];
    }

    #[DataProvider('phoneFormats')]
    public function test_moderator_logs_in_by_phone_in_any_format(string $phone): void
    {
        $moderator = $this->moderator();

        $this->post(route('login.store'), ['login' => $phone, 'password' => self::PASSWORD])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($moderator);
    }

    public function test_email_is_case_insensitive_and_trimmed(): void
    {
        $moderator = $this->moderator();

        $this->post(route('login.store'), ['login' => '  BOSS@Geek.TEST ', 'password' => self::PASSWORD])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($moderator);
    }

    public function test_user_without_moderator_role_gets_same_error_as_wrong_password(): void
    {
        $this->moderator();
        User::factory()->create([
            'email' => 'user@geek.test',
            'password' => self::PASSWORD,
            'role' => UserRole::User,
        ]);

        $this->post(route('login.store'), ['login' => 'user@geek.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors(['login' => LoginModerator::FAILED_MESSAGE]);
        $this->assertGuest();

        $this->post(route('login.store'), ['login' => 'boss@geek.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['login' => LoginModerator::FAILED_MESSAGE]);

        $this->post(route('login.store'), ['login' => 'nobody@geek.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors(['login' => LoginModerator::FAILED_MESSAGE]);

        $this->assertGuest();
    }

    public function test_login_is_locked_after_k_failed_attempts(): void
    {
        $this->moderator();
        $maxAttempts = config('adverts.login.max_attempts');

        for ($i = 1; $i < $maxAttempts; $i++) {
            $this->post(route('login.store'), ['login' => 'boss@geek.test', 'password' => 'wrong'])
                ->assertSessionHasErrors(['login' => LoginModerator::FAILED_MESSAGE]);
        }

        // K-я неудачная попытка включает блокировку.
        $this->post(route('login.store'), ['login' => 'boss@geek.test', 'password' => 'wrong']);

        // Во время блокировки не пускает даже с правильным паролем и показывает оставшееся время.
        // Другой формат того же логина блокировку не обходит.
        $response = $this->post(route('login.store'), ['login' => ' BOSS@geek.test', 'password' => self::PASSWORD]);

        $response->assertSessionHasErrors('login');
        $this->assertMatchesRegularExpression(
            '/Повторите через 1[45] мин \d{2} сек/u',
            session('errors')->first('login'),
        );
        $this->assertGuest();

        // С другого IP этот логин не заблокирован.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->post(route('login.store'), ['login' => 'boss@geek.test', 'password' => self::PASSWORD])
            ->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    public function test_lock_expires_after_m_minutes(): void
    {
        $this->moderator();

        for ($i = 0; $i < config('adverts.login.max_attempts'); $i++) {
            $this->post(route('login.store'), ['login' => '87011234567', 'password' => 'wrong']);
        }

        $this->travel(config('adverts.login.decay_minutes'))->minutes();
        $this->travel(1)->seconds();

        $this->post(route('login.store'), ['login' => '87011234567', 'password' => self::PASSWORD])
            ->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_logout_works_only_via_post(): void
    {
        $moderator = $this->moderator();

        $this->actingAs($moderator)->get('/logout')->assertStatus(405);
        $this->assertAuthenticated();

        $this->actingAs($moderator)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_moderator_who_lost_role_is_logged_out_on_next_request(): void
    {
        $moderator = $this->moderator();
        $this->actingAs($moderator)->get(route('home'))->assertOk();

        $moderator->update(['role' => UserRole::User]);

        $this->get(route('home'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}

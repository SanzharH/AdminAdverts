<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Вход в админ-панель по телефону (в любом формате) или email.
 *
 * - Любая ошибка даёт одно и то же сообщение, чтобы нельзя было узнать,
 *   существует ли аккаунт и есть ли у него роль модератора.
 * - Защита от перебора: после N неудачных попыток для пары «логин + IP»
 *   вход блокируется на M минут (config/adverts.php → login).
 */
class LoginModerator
{
    public const FAILED_MESSAGE = 'Неверный логин или пароль';

    public function handle(string $login, string $password, string $ip): User
    {
        $normalizedLogin = $this->normalizeLogin($login);
        $key = $this->throttleKey($normalizedLogin, $ip);
        $maxAttempts = (int) config('adverts.login.max_attempts');

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $this->throwLockout($key);
        }

        $user = $this->findUser($normalizedLogin);

        $valid = $user !== null
            && Hash::check($password, $user->password)
            && $user->isModerator();

        if (! $valid) {
            RateLimiter::hit($key, (int) config('adverts.login.decay_minutes') * 60);

            // Это была последняя разрешённая попытка — сразу сообщаем о блокировке.
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $this->throwLockout($key);
            }

            throw ValidationException::withMessages(['login' => self::FAILED_MESSAGE]);
        }

        RateLimiter::clear($key);
        Auth::login($user);

        return $user;
    }

    /**
     * Email → нижний регистр без пробелов; иначе пробуем нормализовать как телефон.
     * Ключ блокировки строится от нормализованного логина, чтобы «8 701…» и «+7 701…»
     * считались одним логином и блокировку нельзя было обойти сменой формата.
     */
    private function normalizeLogin(string $login): string
    {
        $login = mb_strtolower(trim($login));

        if (str_contains($login, '@')) {
            return $login;
        }

        return Phone::normalize($login) ?? $login;
    }

    private function findUser(string $normalizedLogin): ?User
    {
        $column = str_contains($normalizedLogin, '@') ? 'email' : 'phone';

        return User::where($column, $normalizedLogin)->first();
    }

    private function throttleKey(string $normalizedLogin, string $ip): string
    {
        return 'login:'.sha1($normalizedLogin).'|'.$ip;
    }

    private function throwLockout(string $key): never
    {
        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            'login' => sprintf(
                'Слишком много неудачных попыток. Повторите через %d мин %02d сек.',
                intdiv($seconds, 60),
                $seconds % 60,
            ),
        ]);
    }
}

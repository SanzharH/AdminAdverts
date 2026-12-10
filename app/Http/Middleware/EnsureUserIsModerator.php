<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Пускает в админку только модераторов.
 * Пользователь подгружается из БД на каждом запросе, поэтому если роль
 * отобрали во время активной сессии, на следующем запросе он будет разлогинен.
 */
class EnsureUserIsModerator
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isModerator()) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withErrors(['login' => 'Сессия завершена: нет прав модератора.']);
    }
}

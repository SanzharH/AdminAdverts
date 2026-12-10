<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\LoginModerator;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, LoginModerator $login): RedirectResponse
    {
        $login->handle(
            $request->string('login')->toString(),
            $request->string('password')->toString(),
            $request->ip(),
        );

        // Новый ID сессии после входа — защита от фиксации сессии.
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

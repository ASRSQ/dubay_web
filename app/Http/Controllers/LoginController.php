<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

final class LoginController
{
    public function show(Request $request)
    {
        if ($user = $request->user()) {
            abort_unless($route = $user->dashboardRoute(), 403);

            return redirect()->route($route);
        }

        return response()->view('login');
    }

    public function store(Request $request)
    {
        if ($request->user()) {
            return $this->show($request);
        }

        $key = 'dubay-login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return response()->view('login', ['warning' => "Muitas tentativas. Tente novamente em $seconds segundos."], 429)
                ->header('Retry-After', $seconds);
        }
        RateLimiter::hit($key, 60);
        $credentials = $request->validate([
            'email' => 'required|string|email|max:254',
            'password' => 'required|string|max:1024',
        ], ['email.*' => 'Informe um e-mail válido.', 'password.*' => 'Informe sua senha.']);

        if (! Auth::guard('web')->attemptWhen($credentials, fn ($user) => $user->dashboardRoute() !== null, $request->boolean('remember'))) {
            return redirect()->route('login')->withErrors(['email' => 'E-mail ou senha inválidos.'])->withInput($request->only('email'));
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->route($request->user()->dashboardRoute());
    }

    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

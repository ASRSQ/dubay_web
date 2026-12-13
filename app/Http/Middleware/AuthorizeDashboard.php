<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class AuthorizeDashboard
{
    public static function enabled(): bool
    {
        return match (app()->environment()) {
            'staging' => (bool) config('dubay.homologation_enabled'),
            'production' => config('dubay.production_enabled') === true && config('dubay.data_driver') === 'real',
            default => false,
        };
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('local')) {
            return $next($request);
        }

        abort_unless(self::enabled(), 404);

        $production = app()->environment('production');
        abort_if($production && ! $request->isSecure(), 404);

        $admin = config($production ? 'dubay.production_admin_email' : 'dubay.homologation_admin_email');
        abort_unless(is_string($admin) && $admin !== '', 404);

        $guard = Auth::guard('web');
        $guard->onceBasic('email');
        abort_unless($guard->user()->email === $admin, 403);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}

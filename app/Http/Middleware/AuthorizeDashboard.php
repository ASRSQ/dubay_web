<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthorizeDashboard
{
    public static function enabled(): bool
    {
        return match (app()->environment()) {
            'local' => true,
            'staging' => (bool) config('dubay.homologation_enabled'),
            'production' => config('dubay.production_enabled') === true && config('dubay.data_driver') === 'real',
            default => false,
        };
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(self::enabled(), 404);
        abort_if(app()->environment('production') && ! $request->isSecure(), 404);

        if (! $request->routeIs('login', 'login.store')) {
            if (! $request->user()) {
                return redirect()->route('login');
            }
            if (! $request->routeIs('logout')) {
                abort_unless($request->user()->dashboardRoute() === ($request->routeIs('panel') ? 'panel' : 'admin.dashboard'), 403);
            }
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}

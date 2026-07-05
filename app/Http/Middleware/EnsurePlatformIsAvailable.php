<?php

namespace App\Http\Middleware;

use App\Support\PlatformSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When the platform is in maintenance mode, blocks tenant/public traffic with a
 * 503 page. Super-admins (and the auth routes that let them sign in) pass
 * through so the operator can still work.
 */
class EnsurePlatformIsAvailable
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! PlatformSettings::bool('maintenance_mode')) {
            return $next($request);
        }

        if ($request->user()?->isSuperAdmin()) {
            return $next($request);
        }

        return response()->view('maintenance', [
            'platform' => PlatformSettings::get('platform_name'),
        ], 503);
    }
}

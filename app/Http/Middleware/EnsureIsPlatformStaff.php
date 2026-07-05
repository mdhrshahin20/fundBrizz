<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates the platform panel to central operators: super-admins or users with an
 * assigned platform-staff role. Per-section access is then narrowed by
 * {@see EnsurePlatformCan}. Runs in the central context only.
 */
class EnsureIsPlatformStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isPlatformStaff(), 403);

        return $next($request);
    }
}

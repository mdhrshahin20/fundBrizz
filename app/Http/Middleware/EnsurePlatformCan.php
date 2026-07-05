<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Narrows a platform route to operators whose role includes the given permission
 * group (e.g. `platform.can:Billing`). Super-admins bypass. Used together with
 * {@see EnsureIsPlatformStaff} on the /admin route group.
 */
class EnsurePlatformCan
{
    public function handle(Request $request, Closure $next, string $group): Response
    {
        abort_unless($request->user()?->canAccessPlatformGroup($group), 403);

        return $next($request);
    }
}

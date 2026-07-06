<?php

namespace App\Http\Middleware;

use App\Support\FeatureFlags;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate a route behind a runtime feature flag. Usage:
 *
 *   Route::get('/beta', ...)->middleware('feature:new_dashboard');
 *
 * Aborts 404 when the flag is disabled for the current workspace (404, not 403,
 * so an unreleased feature is indistinguishable from a missing route).
 */
class EnsureFeatureIsEnabled
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $flag): Response
    {
        if (! FeatureFlags::enabled($flag)) {
            abort(404);
        }

        return $next($request);
    }
}

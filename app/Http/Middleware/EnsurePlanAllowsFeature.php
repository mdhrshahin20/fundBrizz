<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate a tenant route behind a plan feature flag. Usage:
 *
 *   Route::get('/api-keys', ...)->middleware('plan.feature:api_access');
 *
 * Aborts 403 when the current tenant's plan does not unlock the flag. Only
 * meaningful inside the tenant context; on the central domain it is a no-op.
 */
class EnsurePlanAllowsFeature
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $flag): Response
    {
        if (tenancy()->initialized && ! tenant()->planAllows($flag)) {
            abort(403, 'Your plan does not include this feature.');
        }

        return $next($request);
    }
}

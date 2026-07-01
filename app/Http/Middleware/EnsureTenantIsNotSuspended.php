<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks all access to a tenant that a platform super-admin has suspended.
 */
class EnsureTenantIsNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();

        if ($tenant && $tenant->isSuspended()) {
            abort(403, 'This workspace has been suspended. Please contact support.');
        }

        return $next($request);
    }
}

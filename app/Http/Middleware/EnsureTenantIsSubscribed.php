<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate the tenant application behind an active subscription or a valid trial.
 * Applied to the product routes (dashboard, members, …) but NOT to the billing
 * routes, so a lapsed tenant can still reach the page to subscribe.
 */
class EnsureTenantIsSubscribed
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();

        if ($tenant && ! $tenant->hasActiveSubscription() && ! $tenant->onGenericTrial()) {
            return redirect()
                ->route('tenant.billing.show')
                ->with('status', 'Your trial has ended. Choose a plan to continue.');
        }

        return $next($request);
    }
}

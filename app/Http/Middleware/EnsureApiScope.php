<?php

namespace App\Http\Middleware;

use App\Models\TenantApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards a REST API route behind a required scope on the authenticating key.
 * Runs after {@see AuthenticateApiKey}, which stashes the resolved key.
 */
class EnsureApiScope
{
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        $key = $request->attributes->get('api_key');

        if (! $key instanceof TenantApiKey || ! $key->hasScope($scope)) {
            return response()->json([
                'message' => "This API key is missing the required scope: {$scope}",
            ], 403);
        }

        return $next($request);
    }
}

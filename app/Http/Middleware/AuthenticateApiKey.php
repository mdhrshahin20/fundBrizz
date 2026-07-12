<?php

namespace App\Http\Middleware;

use App\Models\TenantApiKey;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates a tenant REST API request by its API key. Tenancy is already
 * initialised (the middleware runs after InitializeTenancyByDomainOrSubdomain),
 * so the key is looked up in the current tenant's DB. Also applies a per-key
 * rate limit. The resolved key is stashed on the request for scope checks.
 */
class AuthenticateApiKey
{
    /** Requests allowed per key, per minute. */
    private const RATE_LIMIT = 120;

    public function handle(Request $request, Closure $next): Response
    {
        if (! tenancy()->initialized) {
            return $this->error('API is only available on a workspace domain.', 404);
        }

        $token = $this->bearerToken($request);

        if ($token === null) {
            return $this->error('Missing API key.', 401);
        }

        $key = TenantApiKey::findByToken($token);

        if ($key === null) {
            return $this->error('Invalid or revoked API key.', 401);
        }

        $limiterKey = 'api-key:'.$key->id;

        if (RateLimiter::tooManyAttempts($limiterKey, self::RATE_LIMIT)) {
            return $this->error('Rate limit exceeded.', 429)
                ->header('Retry-After', (string) RateLimiter::availableIn($limiterKey));
        }

        RateLimiter::hit($limiterKey, 60);
        $key->touchUsage();
        $request->attributes->set('api_key', $key);

        $response = $next($request);
        $response->headers->set('X-RateLimit-Limit', (string) self::RATE_LIMIT);
        $response->headers->set(
            'X-RateLimit-Remaining',
            (string) max(0, self::RATE_LIMIT - RateLimiter::attempts($limiterKey)),
        );

        return $response;
    }

    private function bearerToken(Request $request): ?string
    {
        $bearer = $request->bearerToken();

        if (is_string($bearer) && $bearer !== '') {
            return $bearer;
        }

        $header = $request->header('X-Api-Key');

        return is_string($header) && $header !== '' ? $header : null;
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }
}

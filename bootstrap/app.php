<?php

use App\Http\Middleware\AuthenticateApiKey;
use App\Http\Middleware\EnsureApiScope;
use App\Http\Middleware\EnsureFeatureIsEnabled;
use App\Http\Middleware\EnsureIsPlatformStaff;
use App\Http\Middleware\EnsurePlanAllowsFeature;
use App\Http\Middleware\EnsurePlatformCan;
use App\Http\Middleware\EnsurePlatformIsAvailable;
use App\Http\Middleware\EnsureTenantIsNotSuspended;
use App\Http\Middleware\EnsureTenantIsSubscribed;
use App\Http\Middleware\EnsureUserIsSuperAdmin;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomainOrSubdomain;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // External billing webhooks are verified by signature, not CSRF token.
        $middleware->validateCsrfTokens(except: ['paddle/webhook']);

        // Identify the tenant on every web request. Subdomains of a central
        // domain (acme.localhost) resolve by subdomain label; any other host
        // (a connected custom domain like donate.acme.org) resolves by full
        // domain against the `domains` table. On the central domain itself this
        // is a no-op (see AppServiceProvider::configureTenancy). An unknown
        // custom domain throws TenantCouldNotBeIdentifiedOnDomainException → 404.
        // TenancyServiceProvider raises this middleware's priority so it runs
        // before StartSession. Sessions themselves are pinned to the central
        // connection (see config/session.php) so the DB the session lives in
        // does not flip with tenancy; per-host isolation comes from the
        // host-scoped session cookie (SESSION_DOMAIN=null).
        $middleware->web(prepend: [
            InitializeTenancyByDomainOrSubdomain::class,
        ]);

        // The tenant REST API (routes/api.php) also runs on tenant hosts, so it
        // must identify the tenant before the API-key middleware looks the key
        // up in the tenant DB. No session/CSRF (token auth, stateless).
        $middleware->api(prepend: [
            InitializeTenancyByDomainOrSubdomain::class,
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'tenant.subscribed' => EnsureTenantIsSubscribed::class,
            'tenant.active' => EnsureTenantIsNotSuspended::class,
            'platform.available' => EnsurePlatformIsAvailable::class,
            'platform' => EnsureIsPlatformStaff::class,
            'platform.can' => EnsurePlatformCan::class,
            'super-admin' => EnsureUserIsSuperAdmin::class,
            'plan.feature' => EnsurePlanAllowsFeature::class,
            'feature' => EnsureFeatureIsEnabled::class,
            'api.key' => AuthenticateApiKey::class,
            'api.scope' => EnsureApiScope::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // An unknown subdomain (no matching tenant) should look like a missing
        // page, not a server error.
        $exceptions->render(function (TenantCouldNotBeIdentifiedOnDomainException $e, Request $request) {
            abort(404);
        });
    })->create();

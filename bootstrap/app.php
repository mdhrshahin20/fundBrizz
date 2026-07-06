<?php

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
use Stancl\Tenancy\Middleware\InitializeTenancyBySubdomain;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // External billing webhooks are verified by signature, not CSRF token.
        $middleware->validateCsrfTokens(except: ['paddle/webhook']);

        // Identify the tenant from the subdomain on every web request. On the
        // central domain this is a no-op (see AppServiceProvider::configureTenancy).
        // TenancyServiceProvider raises this middleware's priority so it runs
        // before StartSession. Sessions themselves are pinned to the central
        // connection (see config/session.php) so the DB the session lives in
        // does not flip with tenancy; per-subdomain isolation comes from the
        // host-scoped session cookie (SESSION_DOMAIN=null).
        $middleware->web(prepend: [
            InitializeTenancyBySubdomain::class,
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

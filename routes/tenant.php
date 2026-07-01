<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\BillingController;
use App\Http\Controllers\Tenant\MemberController;
use App\Support\RolesAndPermissions;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Features\UserImpersonation;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Tenant-only paths, served from tenant subdomains. Tenancy is initialized
| globally by InitializeTenancyBySubdomain (bootstrap/app.php); here we only
| block these routes on the central domain. The shared "/" and "/dashboard"
| entry points live in routes/web.php (HomeController / DashboardController).
|
*/

Route::middleware([
    'web',
    PreventAccessFromCentralDomains::class,
    'tenant.active', // block suspended workspaces entirely
])->group(function () {
    // Consume a one-time impersonation token (seamless onboarding + super-admin
    // "log in as"). Guests allowed — it establishes the session.
    Route::get('/welcome/{token}', function (string $token) {
        return UserImpersonation::makeResponse($token);
    })->name('tenant.impersonate');

    Route::middleware(['auth', 'verified'])->group(function () {
        // Billing is always reachable (even without an active subscription) so a
        // lapsed tenant can re-subscribe. Viewing requires billing.view; taking
        // action (checkout / portal) requires billing.manage.
        Route::get('/billing', [BillingController::class, 'show'])
            ->middleware('can:'.RolesAndPermissions::BILLING_VIEW)
            ->name('tenant.billing.show');
        Route::post('/billing/checkout', [BillingController::class, 'checkout'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.billing.checkout');
        Route::get('/billing/portal', [BillingController::class, 'portal'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.billing.portal');

        // Team member management, gated behind an active subscription or trial
        // and the matching permission (seeded per-tenant via spatie).
        Route::middleware('tenant.subscribed')->group(function () {
            Route::get('/members', [MemberController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::MEMBERS_VIEW)
                ->name('tenant.members.index');
            Route::post('/members', [MemberController::class, 'store'])
                ->middleware('can:'.RolesAndPermissions::MEMBERS_INVITE)
                ->name('tenant.members.store');
            Route::patch('/members/{user}', [MemberController::class, 'update'])
                ->middleware('can:'.RolesAndPermissions::MEMBERS_UPDATE)
                ->name('tenant.members.update');
            Route::delete('/members/{user}', [MemberController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::MEMBERS_DELETE)
                ->name('tenant.members.destroy');
        });
    });
});

<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\BillingController;
use App\Http\Controllers\Tenant\CampaignController;
use App\Http\Controllers\Tenant\DonationController;
use App\Http\Controllers\Tenant\DonorController;
use App\Http\Controllers\Tenant\MemberController;
use App\Http\Controllers\Tenant\PaymentGatewayController;
use App\Http\Controllers\Tenant\PublicCampaignController;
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

    // Public (unauthenticated) hosted fundraising page + donation submission.
    // No auth/subscription gate — supporters must be able to give freely.
    Route::get('/c/{campaign:slug}', [PublicCampaignController::class, 'show'])
        ->name('public.campaign.show');
    Route::post('/c/{campaign:slug}/donate', [PublicCampaignController::class, 'donate'])
        ->name('public.campaign.donate');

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

        // Payment gateway — each tenant sets up its own donation gateway, either
        // via Stripe Connect or its own API keys. Not subscription-gated (accepting
        // donations shouldn't depend on the tenant's own plan being active).
        Route::get('/payment-gateway', [PaymentGatewayController::class, 'show'])
            ->middleware('can:'.RolesAndPermissions::BILLING_VIEW)
            ->name('tenant.payment-gateway.show');
        Route::post('/payment-gateway/connect', [PaymentGatewayController::class, 'connect'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.payment-gateway.connect');
        Route::get('/payment-gateway/return', [PaymentGatewayController::class, 'return'])
            ->middleware('can:'.RolesAndPermissions::BILLING_VIEW)
            ->name('tenant.payment-gateway.return');
        Route::put('/payment-gateway/keys', [PaymentGatewayController::class, 'saveKeys'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.payment-gateway.keys');
        Route::delete('/payment-gateway', [PaymentGatewayController::class, 'disconnect'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.payment-gateway.disconnect');

        // Team member management, gated behind an active subscription or trial
        // and the matching permission (seeded per-tenant via spatie).
        Route::middleware('tenant.subscribed')->group(function () {
            // Fundraising campaigns.
            Route::get('/campaigns', [CampaignController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.campaigns.index');
            Route::get('/campaigns/create', [CampaignController::class, 'create'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_CREATE)
                ->name('tenant.campaigns.create');
            Route::post('/campaigns', [CampaignController::class, 'store'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_CREATE)
                ->name('tenant.campaigns.store');
            Route::get('/campaigns/{campaign}/edit', [CampaignController::class, 'edit'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.campaigns.edit');
            Route::put('/campaigns/{campaign}', [CampaignController::class, 'update'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.campaigns.update');
            Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_DELETE)
                ->name('tenant.campaigns.destroy');

            // Donor CRM.
            Route::get('/donors', [DonorController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.donors.index');
            Route::get('/donors/create', [DonorController::class, 'create'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.donors.create');
            Route::post('/donors', [DonorController::class, 'store'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.donors.store');
            Route::get('/donors/{donor}', [DonorController::class, 'show'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.donors.show');
            Route::get('/donors/{donor}/edit', [DonorController::class, 'edit'])
                ->middleware('can:'.RolesAndPermissions::DONORS_UPDATE)
                ->name('tenant.donors.edit');
            Route::put('/donors/{donor}', [DonorController::class, 'update'])
                ->middleware('can:'.RolesAndPermissions::DONORS_UPDATE)
                ->name('tenant.donors.update');
            Route::delete('/donors/{donor}', [DonorController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::DONORS_DELETE)
                ->name('tenant.donors.destroy');

            // Donations (manually recorded / offline gifts).
            Route::get('/donations', [DonationController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_VIEW)
                ->name('tenant.donations.index');
            Route::get('/donations/create', [DonationController::class, 'create'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_CREATE)
                ->name('tenant.donations.create');
            Route::post('/donations', [DonationController::class, 'store'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_CREATE)
                ->name('tenant.donations.store');
            Route::delete('/donations/{donation}', [DonationController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_DELETE)
                ->name('tenant.donations.destroy');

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

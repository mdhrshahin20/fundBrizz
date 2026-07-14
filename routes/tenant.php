<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\AiController;
use App\Http\Controllers\Tenant\AnalyticsController;
use App\Http\Controllers\Tenant\ApiKeyController;
use App\Http\Controllers\Tenant\AuditController;
use App\Http\Controllers\Tenant\AutomationController;
use App\Http\Controllers\Tenant\BillingController;
use App\Http\Controllers\Tenant\CampaignController;
use App\Http\Controllers\Tenant\CampaignUpdateController;
use App\Http\Controllers\Tenant\CheckinController;
use App\Http\Controllers\Tenant\DomainController;
use App\Http\Controllers\Tenant\DonationController;
use App\Http\Controllers\Tenant\DonorController;
use App\Http\Controllers\Tenant\DonorExportController;
use App\Http\Controllers\Tenant\DonorImportController;
use App\Http\Controllers\Tenant\DonorInsightsController;
use App\Http\Controllers\Tenant\DonorSegmentController;
use App\Http\Controllers\Tenant\EmailCampaignController;
use App\Http\Controllers\Tenant\EmailNotificationController;
use App\Http\Controllers\Tenant\EmbedController;
use App\Http\Controllers\Tenant\EventController;
use App\Http\Controllers\Tenant\GettingStartedController;
use App\Http\Controllers\Tenant\GrantController;
use App\Http\Controllers\Tenant\InsightsController;
use App\Http\Controllers\Tenant\MemberController;
use App\Http\Controllers\Tenant\OnboardingController;
use App\Http\Controllers\Tenant\OrganizationController;
use App\Http\Controllers\Tenant\OrganizationGroupController;
use App\Http\Controllers\Tenant\P2PController;
use App\Http\Controllers\Tenant\PaymentGatewayController;
use App\Http\Controllers\Tenant\PublicCampaignController;
use App\Http\Controllers\Tenant\PublicEventController;
use App\Http\Controllers\Tenant\PublicInsightsController;
use App\Http\Controllers\Tenant\PublicP2PController;
use App\Http\Controllers\Tenant\PublicRecurringController;
use App\Http\Controllers\Tenant\PublicTicketController;
use App\Http\Controllers\Tenant\PublicUnsubscribeController;
use App\Http\Controllers\Tenant\PublicVolunteerController;
use App\Http\Controllers\Tenant\PushBroadcastController;
use App\Http\Controllers\Tenant\PushController;
use App\Http\Controllers\Tenant\PwaController;
use App\Http\Controllers\Tenant\QrController;
use App\Http\Controllers\Tenant\ReceiptController;
use App\Http\Controllers\Tenant\RecurringDonationController;
use App\Http\Controllers\Tenant\ReportController;
use App\Http\Controllers\Tenant\RoleController;
use App\Http\Controllers\Tenant\SsoController;
use App\Http\Controllers\Tenant\TourController;
use App\Http\Controllers\Tenant\VolunteerController;
use App\Http\Controllers\Tenant\WebhookController;
use App\Http\Controllers\Tenant\WebsiteController;
use App\Http\Controllers\Tenant\WhiteLabelController;
use App\Http\Controllers\Tenant\WidgetController;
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
    'platform.available', // maintenance mode gate (super-admins pass through)
    'tenant.active', // block suspended workspaces entirely
])->group(function () {
    // Consume a one-time impersonation token (seamless onboarding + super-admin
    // "log in as"). Guests allowed — it establishes the session.
    Route::get('/welcome/{token}', function (string $token) {
        return UserImpersonation::makeResponse($token);
    })->name('tenant.impersonate');

    // OIDC single sign-on round-trip (guest: establishes the tenant session).
    Route::get('/sso/redirect', [SsoController::class, 'redirect'])
        ->name('tenant.sso.redirect');
    Route::get('/sso/callback', [SsoController::class, 'callback'])
        ->name('tenant.sso.callback');

    // Public (unauthenticated) hosted fundraising pages + donation submission.
    // No auth/subscription gate — supporters must be able to browse and give freely.
    Route::get('/c', [PublicCampaignController::class, 'index'])
        ->name('public.campaigns.index');
    Route::get('/c/{campaign:slug}', [PublicCampaignController::class, 'show'])
        ->name('public.campaign.show');
    Route::post('/c/{campaign:slug}/donate', [PublicCampaignController::class, 'donate'])
        ->name('public.campaign.donate');

    // Public read-only shared analytics dashboard (per-tenant share token).
    Route::get('/insights/{token}', [PublicInsightsController::class, 'show'])
        ->name('public.insights.show');

    // Public volunteer signup.
    Route::get('/volunteer', [PublicVolunteerController::class, 'create'])
        ->name('public.volunteer.create');
    Route::post('/volunteer', [PublicVolunteerController::class, 'store'])
        ->name('public.volunteer.store');

    // Public hosted event pages (listing + detail).
    Route::get('/e', [PublicEventController::class, 'index'])
        ->name('public.events.index');
    Route::get('/e/{event:slug}', [PublicEventController::class, 'show'])
        ->name('public.event.show');
    Route::post('/e/{event:slug}/tickets', [PublicTicketController::class, 'store'])
        ->name('public.event.tickets.store');
    Route::get('/tickets/{reference}', [PublicTicketController::class, 'show'])
        ->name('public.tickets.show');

    // Post-donation thank-you page (reached via a signed URL after a gift).
    Route::get('/thank-you/{donation}', [PublicCampaignController::class, 'thankYou'])
        ->middleware('signed')
        ->name('public.donation.thankyou');

    // Peer-to-peer fundraising — supporters start their own page for a campaign.
    Route::get('/c/{campaign:slug}/start', [PublicP2PController::class, 'create'])
        ->name('public.p2p.create');
    Route::post('/c/{campaign:slug}/start', [PublicP2PController::class, 'store'])
        ->name('public.p2p.store');
    Route::get('/p/{p2pPage:slug}', [PublicP2PController::class, 'show'])
        ->name('public.p2p.show');
    // Fundraiser's passwordless dashboard (magic link).
    Route::get('/fundraiser/{token}', [PublicP2PController::class, 'manage'])
        ->name('public.p2p.manage');
    Route::patch('/fundraiser/{token}', [PublicP2PController::class, 'update'])
        ->name('public.p2p.manage.update');

    // Donor self-service portal for a recurring gift (password-less magic link).
    Route::get('/give/{token}', [PublicRecurringController::class, 'show'])
        ->name('public.recurring.show');
    Route::patch('/give/{token}', [PublicRecurringController::class, 'update'])
        ->name('public.recurring.update');

    // One-click marketing unsubscribe (donor-shareable token from email footer).
    Route::get('/unsubscribe/{token}', [PublicUnsubscribeController::class, 'show'])
        ->name('public.unsubscribe');

    // Public printable tax receipt (donor-shareable by token).
    Route::get('/r/{token}', [ReceiptController::class, 'show'])
        ->name('public.receipt.show');
    Route::get('/r/{token}/pdf', [ReceiptController::class, 'download'])
        ->name('public.receipt.pdf');

    // Web-push subscription capture (guest — donors opt in on the hosted site).
    Route::post('/push/subscribe', [PushController::class, 'subscribe'])
        ->name('public.push.subscribe');
    Route::post('/push/unsubscribe', [PushController::class, 'unsubscribe'])
        ->name('public.push.unsubscribe');

    // Progressive Web App shell (branded manifest, icon, service worker, offline).
    Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])
        ->name('public.pwa.manifest');
    Route::get('/pwa-icon.svg', [PwaController::class, 'icon'])
        ->name('public.pwa.icon');
    Route::get('/sw.js', [PwaController::class, 'serviceWorker'])
        ->name('public.pwa.sw');
    Route::get('/offline', [PwaController::class, 'offline'])
        ->name('public.pwa.offline');

    // Embeddable donation widget (iframe card + JS loader), frameable anywhere.
    Route::get('/embed.js', [EmbedController::class, 'script'])
        ->name('public.embed.script');
    Route::get('/embed/c/{campaign:slug}', [EmbedController::class, 'card'])
        ->name('public.embed.card');
    Route::get('/embed/c/{campaign:slug}/stats', [EmbedController::class, 'stats'])
        ->name('public.embed.stats');
    Route::get('/embed/c/{campaign:slug}/thermometer', [EmbedController::class, 'thermometer'])
        ->name('public.embed.thermometer');
    Route::get('/embed/c/{campaign:slug}/ticker', [EmbedController::class, 'ticker'])
        ->name('public.embed.ticker');
    Route::get('/embed/c/{campaign:slug}/qr', [EmbedController::class, 'qr'])
        ->name('public.embed.qr');
    // NB llms.txt + sitemap.xml are host-aware routes in web.php (they must
    // coexist with the central marketing sitemap at the same path).

    Route::middleware(['auth', 'verified'])->group(function () {
        // First-run onboarding wizard (name → branding → regional). Reachable
        // before subscription/onboarding gates so a new org can complete setup.
        Route::get('/onboarding', [OnboardingController::class, 'show'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.onboarding.show');
        Route::post('/onboarding', [OnboardingController::class, 'store'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.onboarding.store');

        // Post-onboarding "Workspace Ready" activation checklist.
        Route::get('/getting-started', [GettingStartedController::class, 'index'])
            ->name('tenant.getting-started');

        // Dismiss the guided dashboard tour for the current member.
        Route::post('/tour/complete', [TourController::class, 'complete'])
            ->name('tenant.tour.complete');

        // Billing is always reachable (even without an active subscription) so a
        // lapsed tenant can re-subscribe. Viewing requires billing.view; taking
        // action (checkout / portal) requires billing.manage.
        Route::get('/billing', [BillingController::class, 'show'])
            ->middleware('can:'.RolesAndPermissions::BILLING_VIEW)
            ->name('tenant.billing.show');
        Route::post('/billing/coupon', [BillingController::class, 'previewCoupon'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.billing.coupon');
        Route::post('/billing/checkout', [BillingController::class, 'checkout'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.billing.checkout');
        Route::post('/billing/paddle-checkout/{plan}', [BillingController::class, 'paddleCheckout'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.billing.paddle-checkout');
        Route::post('/billing/swap', [BillingController::class, 'swap'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.billing.swap');
        Route::post('/billing/cancel', [BillingController::class, 'cancel'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.billing.cancel');
        Route::post('/billing/resume', [BillingController::class, 'resume'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.billing.resume');
        Route::post('/billing/pause', [BillingController::class, 'pause'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.billing.pause');
        Route::post('/billing/retry', [BillingController::class, 'retry'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.billing.retry');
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
        Route::put('/payment-gateway/paypal', [PaymentGatewayController::class, 'savePayPal'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.payment-gateway.paypal');
        Route::put('/payment-gateway/offline', [PaymentGatewayController::class, 'saveOffline'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.payment-gateway.offline');
        Route::delete('/payment-gateway', [PaymentGatewayController::class, 'disconnect'])
            ->middleware('can:'.RolesAndPermissions::BILLING_MANAGE)
            ->name('tenant.payment-gateway.disconnect');

        // Organization settings (profile · branding · regional). Not
        // subscription-gated so a lapsed workspace can still manage itself.
        Route::get('/organization', [OrganizationController::class, 'edit'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_VIEW)
            ->name('tenant.organization.edit');
        Route::patch('/organization/profile', [OrganizationController::class, 'updateProfile'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.organization.profile');
        Route::patch('/organization/branding', [OrganizationController::class, 'updateBranding'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.organization.branding');
        Route::patch('/organization/regional', [OrganizationController::class, 'updateRegional'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.organization.regional');
        Route::patch('/organization/receipts', [OrganizationController::class, 'updateReceipts'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.organization.receipts');
        Route::get('/branding', [OrganizationController::class, 'branding'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_VIEW)
            ->name('tenant.branding.edit');
        Route::post('/branding', [OrganizationController::class, 'updateBrandingStudio'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.branding.update');
        // Email notification centre — outbound settings + editable templates.
        Route::get('/emails', [EmailNotificationController::class, 'index'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_VIEW)
            ->name('tenant.emails.index');
        Route::patch('/emails/settings', [EmailNotificationController::class, 'updateSettings'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.emails.settings');
        Route::patch('/emails/templates/{key}', [EmailNotificationController::class, 'updateTemplate'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.emails.template');
        Route::post('/emails/templates/{key}/test', [EmailNotificationController::class, 'sendTest'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.emails.test');

        // Developer API keys for the tenant REST API. Tokens are revealed once.
        Route::get('/api-keys', [ApiKeyController::class, 'index'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_VIEW)
            ->name('tenant.api-keys.index');
        Route::post('/api-keys', [ApiKeyController::class, 'store'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.api-keys.store');
        Route::delete('/api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.api-keys.destroy');

        // Outbound webhooks: endpoints + delivery log + replay.
        Route::get('/webhooks', [WebhookController::class, 'index'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_VIEW)
            ->name('tenant.webhooks.index');
        Route::post('/webhooks', [WebhookController::class, 'store'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.webhooks.store');
        Route::patch('/webhooks/{webhook}', [WebhookController::class, 'update'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.webhooks.update');
        Route::delete('/webhooks/{webhook}', [WebhookController::class, 'destroy'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.webhooks.destroy');
        Route::post('/webhooks/deliveries/{delivery}/replay', [WebhookController::class, 'replay'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.webhooks.replay');

        // Public-website customization (home content, SEO, AEO/FAQ).
        Route::get('/website', [WebsiteController::class, 'edit'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_VIEW)
            ->name('tenant.website.edit');
        Route::patch('/website', [WebsiteController::class, 'update'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.website.update');

        Route::get('/domain', [DomainController::class, 'edit'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_VIEW)
            ->name('tenant.domain.edit');
        Route::post('/domain', [DomainController::class, 'store'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.domain.store');
        Route::post('/domain/verify', [DomainController::class, 'verify'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.domain.verify');
        Route::delete('/domain', [DomainController::class, 'destroy'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.domain.destroy');

        // White-label controls (plan-gated in the resolver; page always renders).
        Route::get('/white-label', [WhiteLabelController::class, 'edit'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_VIEW)
            ->name('tenant.white-label.edit');
        Route::put('/white-label', [WhiteLabelController::class, 'update'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.white-label.update');

        // Org-of-orgs console (combined overview across grouped workspaces).
        Route::get('/organizations', [OrganizationGroupController::class, 'index'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_VIEW)
            ->name('tenant.organizations.index');

        // Single sign-on (OIDC) admin configuration.
        Route::get('/sso', [SsoController::class, 'edit'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_VIEW)
            ->name('tenant.sso.edit');
        Route::put('/sso', [SsoController::class, 'update'])
            ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
            ->name('tenant.sso.update');

        // Team member management, gated behind an active subscription or trial
        // and the matching permission (seeded per-tenant via spatie).
        Route::middleware('tenant.subscribed')->group(function () {
            // Fundraising campaigns.
            Route::get('/campaigns', [CampaignController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.campaigns.index');
            // Peer-to-peer fundraiser overview.
            Route::get('/p2p', [P2PController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.p2p.index');
            Route::get('/campaigns/create', [CampaignController::class, 'create'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_CREATE)
                ->name('tenant.campaigns.create');
            Route::post('/campaigns', [CampaignController::class, 'store'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_CREATE)
                ->name('tenant.campaigns.store');
            Route::post('/campaigns/{campaign}/clone', [CampaignController::class, 'clone'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_CREATE)
                ->name('tenant.campaigns.clone');
            Route::get('/campaigns/{campaign}/edit', [CampaignController::class, 'edit'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.campaigns.edit');
            Route::get('/campaigns/{campaign}/analytics', [CampaignController::class, 'analytics'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.campaigns.analytics');

            // Web-push broadcast composer (send a notification to subscribers).
            Route::get('/push', [PushBroadcastController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.push.index');
            Route::post('/push', [PushBroadcastController::class, 'send'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.push.send');

            // Scan-to-donate QR codes: gallery, printable poster, SVG download.
            Route::get('/qr-posters', [QrController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.qr.index');
            Route::get('/qr-posters/{campaign}/poster', [QrController::class, 'poster'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.qr.poster');
            Route::get('/qr-posters/{campaign}/download', [QrController::class, 'download'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.qr.download');
            Route::put('/campaigns/{campaign}', [CampaignController::class, 'update'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.campaigns.update');
            Route::patch('/campaigns/{campaign}/autosave', [CampaignController::class, 'autosave'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.campaigns.autosave');
            Route::post('/campaigns/{campaign}/image', [CampaignController::class, 'uploadImage'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.campaigns.image');
            Route::delete('/campaigns/{campaign}/image', [CampaignController::class, 'destroyImage'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.campaigns.image.destroy');
            Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_DELETE)
                ->name('tenant.campaigns.destroy');

            // AI Assistant — grounded, editable drafts (gated by platform config).
            Route::post('/ai/campaign-draft', [AiController::class, 'campaignDraft'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.ai.campaign-draft');
            Route::post('/ai/campaign-coach/{campaign}', [AiController::class, 'campaignCoach'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.ai.campaign-coach');
            Route::post('/ai/copy', [AiController::class, 'copy'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.ai.copy');
            Route::post('/ai/grant', [AiController::class, 'grantProposal'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.ai.grant');
            Route::post('/ai/donor-strategy', [AiController::class, 'donorStrategy'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.ai.donor-strategy');

            // AI grant-proposal drafter workspace.
            Route::get('/grants', [GrantController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.grants.index');

            // Donor lapse-risk & upgrade insights.
            Route::get('/donors/insights', [DonorInsightsController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.donors.insights');

            // Events & ticketing (admin management; checkout is public).
            Route::get('/events', [EventController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.events.index');
            Route::get('/events/create', [EventController::class, 'create'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_CREATE)
                ->name('tenant.events.create');
            Route::post('/events', [EventController::class, 'store'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_CREATE)
                ->name('tenant.events.store');
            Route::get('/events/{event}/edit', [EventController::class, 'edit'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.events.edit');
            Route::get('/events/{event}/attendees', [EventController::class, 'attendees'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.events.attendees');
            Route::get('/events/{event}/attendees.csv', [EventController::class, 'exportAttendees'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.events.attendees.export');
            Route::patch('/events/{event}/tickets/{ticket}/paid', [EventController::class, 'markTicketPaid'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.events.tickets.paid');
            Route::post('/events/{event}', [EventController::class, 'update'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.events.update');
            Route::delete('/events/{event}', [EventController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_DELETE)
                ->name('tenant.events.destroy');
            // Volunteers (roster, hours logging, certificates). Reuse donor perms.
            Route::get('/volunteers', [VolunteerController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.volunteers.index');
            Route::get('/volunteers/{volunteer}', [VolunteerController::class, 'show'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.volunteers.show');
            Route::get('/volunteers/{volunteer}/certificate', [VolunteerController::class, 'certificate'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.volunteers.certificate');
            Route::patch('/volunteers/{volunteer}', [VolunteerController::class, 'update'])
                ->middleware('can:'.RolesAndPermissions::DONORS_UPDATE)
                ->name('tenant.volunteers.update');
            Route::post('/volunteers/{volunteer}/hours', [VolunteerController::class, 'logHours'])
                ->middleware('can:'.RolesAndPermissions::DONORS_UPDATE)
                ->name('tenant.volunteers.hours.store');
            Route::delete('/volunteers/{volunteer}/hours/{hour}', [VolunteerController::class, 'destroyHours'])
                ->middleware('can:'.RolesAndPermissions::DONORS_UPDATE)
                ->name('tenant.volunteers.hours.destroy');
            Route::delete('/volunteers/{volunteer}', [VolunteerController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::DONORS_DELETE)
                ->name('tenant.volunteers.destroy');

            // Staff QR check-in (mobile-web scanner + per-scan JSON endpoint).
            Route::get('/events/{event}/check-in', [CheckinController::class, 'scanner'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.events.checkin');
            Route::post('/events/{event}/check-in', [CheckinController::class, 'checkin'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.events.checkin.store');

            // Campaign progress updates (timeline on the hosted page).
            Route::post('/campaigns/{campaign}/updates', [CampaignUpdateController::class, 'store'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.campaigns.updates.store');
            Route::delete('/campaigns/{campaign}/updates/{update}', [CampaignUpdateController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_UPDATE)
                ->name('tenant.campaigns.updates.destroy');

            // Donor CRM.
            Route::get('/donors', [DonorController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.donors.index');
            Route::get('/donors/create', [DonorController::class, 'create'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.donors.create');
            Route::get('/donors/import', [DonorImportController::class, 'create'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.donors.import');
            Route::post('/donors/import', [DonorImportController::class, 'store'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.donors.import.store');
            Route::get('/donors/export', [DonorExportController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.donors.export');
            Route::post('/donor-segments', [DonorSegmentController::class, 'store'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.donor-segments.store');
            Route::delete('/donor-segments/{segment}', [DonorSegmentController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.donor-segments.destroy');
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
            Route::patch('/donations/{donation}/confirm', [DonationController::class, 'confirm'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_CREATE)
                ->name('tenant.donations.confirm');
            Route::delete('/donations/{donation}', [DonationController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_DELETE)
                ->name('tenant.donations.destroy');

            // Marketing broadcasts (email campaigns to donor segments).
            Route::get('/broadcasts', [EmailCampaignController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.broadcasts.index');
            Route::get('/broadcasts/create', [EmailCampaignController::class, 'create'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.broadcasts.create');
            Route::post('/broadcasts', [EmailCampaignController::class, 'store'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.broadcasts.store');
            Route::get('/broadcasts/{emailCampaign}', [EmailCampaignController::class, 'show'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.broadcasts.show');
            Route::post('/broadcasts/{emailCampaign}/send', [EmailCampaignController::class, 'send'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.broadcasts.send');
            Route::delete('/broadcasts/{emailCampaign}', [EmailCampaignController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.broadcasts.destroy');

            // Marketing automations (trigger → drip email steps).
            Route::get('/automations', [AutomationController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.automations.index');
            Route::post('/automations', [AutomationController::class, 'store'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.automations.store');
            Route::get('/automations/{automation}', [AutomationController::class, 'show'])
                ->middleware('can:'.RolesAndPermissions::DONORS_VIEW)
                ->name('tenant.automations.show');
            Route::patch('/automations/{automation}', [AutomationController::class, 'update'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.automations.update');
            Route::delete('/automations/{automation}', [AutomationController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::DONORS_CREATE)
                ->name('tenant.automations.destroy');

            // Analytics dashboard (metrics, trends, top campaigns, activity).
            Route::get('/analytics', [AnalyticsController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_VIEW)
                ->name('tenant.analytics.index');

            // Advanced insights (funnel, cohorts, forecast, sources) + share link.
            Route::get('/insights', [InsightsController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_VIEW)
                ->name('tenant.insights.index');
            Route::post('/insights/share', [InsightsController::class, 'share'])
                ->middleware('can:'.RolesAndPermissions::SETTINGS_MANAGE)
                ->name('tenant.insights.share');

            // Embed-code builder for the public donation widgets.
            Route::get('/widgets', [WidgetController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::CAMPAIGNS_VIEW)
                ->name('tenant.widgets.index');

            // Reports (donation + tax) with CSV export, and issuing receipts.
            Route::get('/reports', [ReportController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_VIEW)
                ->name('tenant.reports.index');
            Route::get('/reports/export', [ReportController::class, 'export'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_VIEW)
                ->name('tenant.reports.export');
            Route::get('/receipts/{donation}', [ReceiptController::class, 'issue'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_VIEW)
                ->name('tenant.receipts.issue');

            // Recurring donations dashboard + management.
            Route::get('/recurring', [RecurringDonationController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_VIEW)
                ->name('tenant.recurring.index');
            Route::patch('/recurring/{recurring}', [RecurringDonationController::class, 'update'])
                ->middleware('can:'.RolesAndPermissions::DONATIONS_CREATE)
                ->name('tenant.recurring.update');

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

            // Roles & permissions matrix (editing plan-gated in the controller).
            Route::get('/roles', [RoleController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::MEMBERS_VIEW)
                ->name('tenant.roles.index');
            Route::post('/roles', [RoleController::class, 'store'])
                ->middleware('can:'.RolesAndPermissions::MEMBERS_UPDATE)
                ->name('tenant.roles.store');
            Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])
                ->middleware('can:'.RolesAndPermissions::MEMBERS_UPDATE)
                ->name('tenant.roles.permissions');
            Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
                ->middleware('can:'.RolesAndPermissions::MEMBERS_DELETE)
                ->name('tenant.roles.destroy');

            // Workspace activity log (viewing plan-gated in the controller).
            Route::get('/audit', [AuditController::class, 'index'])
                ->middleware('can:'.RolesAndPermissions::SETTINGS_VIEW)
                ->name('tenant.audit.index');
        });
    });
});

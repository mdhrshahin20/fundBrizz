<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AiSettingsController;
use App\Http\Controllers\Admin\ApiKeyController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BillingGatewayController;
use App\Http\Controllers\Admin\BillingOverviewController;
use App\Http\Controllers\Admin\BlogCategoryController;
use App\Http\Controllers\Admin\BlogCommentController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\EmailSettingsController;
use App\Http\Controllers\Admin\FeatureFlagController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\PushSettingsController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\SystemHealthController;
use App\Http\Controllers\Admin\TaxController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\WebhookController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\Central\WorkspaceRegistrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Tenant\PublicSiteController as TenantPublicSiteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| These routes are NOT domain-constrained. Central (marketing / platform) and
| tenant behaviour is decided by the tenancy context that the global
| InitializeTenancyBySubdomain middleware establishes per request. Keeping the
| routes relative means Wayfinder generates same-origin URLs that work behind
| any host or port. Tenant-only paths (members, billing, …) live in
| routes/tenant.php, protected by PreventAccessFromCentralDomains.
|
*/

// Paddle billing webhooks (central, no auth — verified by Cashier Paddle's
// signature middleware). Registered manually so it doesn't collide with the
// Stripe Cashier webhook route (see AppServiceProvider::register).
Route::post('/paddle/webhook', Laravel\Paddle\Http\Controllers\WebhookController::class)
    ->name('paddle.webhook');

// Root + dashboard are shared entry points (see the controllers).
Route::get('/', HomeController::class)->name('home');
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Public marketing site (central domain). Static Inertia pages.
Route::controller(MarketingController::class)->name('marketing.')->group(function () {
    Route::get('/product', 'product')->name('product');
    Route::get('/features', 'features')->name('features');
    Route::get('/pricing', 'pricing')->name('pricing');
    Route::get('/use-cases', 'useCases')->name('use-cases');
    Route::get('/integrations', 'integrations')->name('integrations');
    Route::get('/security', 'security')->name('security');
    Route::get('/about', 'about')->name('about');
    Route::get('/compare', 'comparison')->name('compare');
    Route::get('/contact', 'contact')->name('contact');
});

// Public marketing blog (central domain). Only published posts are served.
Route::controller(BlogController::class)->name('blog.')->group(function () {
    Route::get('/blog', 'index')->name('index');
    Route::get('/blog/{post:slug}', 'show')->name('show');
    Route::post('/blog/{post:slug}/comments', 'comment')
        ->middleware('throttle:10,1')->name('comment');
});

// SEO sitemap + AEO llms.txt. Host-aware: on a tenant subdomain/custom domain
// these describe that organization's public site; on the central domain the
// sitemap covers the marketing pages + blog (there is no central llms.txt).
Route::get('/sitemap.xml', function () {
    return tenancy()->initialized
        ? app(TenantPublicSiteController::class)->sitemap()
        : app(SitemapController::class)();
})->name('sitemap');
Route::get('/llms.txt', function () {
    abort_unless(tenancy()->initialized, 404);

    return app(TenantPublicSiteController::class)->llms();
})->name('llms');

// Workspace sign-up (central). Guests only.
Route::middleware('guest')->group(function () {
    Route::get('register', [WorkspaceRegistrationController::class, 'create'])->name('register');
    Route::post('register', [WorkspaceRegistrationController::class, 'store'])->name('register.store');
});

// Platform operator panel (central super-admins + assigned staff). Each section
// is narrowed to the role's permission groups via `platform.can:<Group>`.
Route::middleware(['auth', 'platform'])->prefix('admin')->name('admin.')->group(function () {
    // The operator home is reachable by any platform staff (their landing page).
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::middleware('platform.can:Customers')->group(function () {
        Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
        Route::get('/tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show');
        Route::post('/tenants/{tenant}/suspend', [TenantController::class, 'suspend'])->name('tenants.suspend');
        Route::post('/tenants/{tenant}/unsuspend', [TenantController::class, 'unsuspend'])->name('tenants.unsuspend');
        Route::post('/tenants/{tenant}/reset-trial', [TenantController::class, 'resetTrial'])->name('tenants.reset-trial');
        Route::post('/tenants/{tenant}/refund', [TenantController::class, 'refund'])->name('tenants.refund');
        Route::put('/tenants/{tenant}/profile', [TenantController::class, 'updateProfile'])->name('tenants.profile');
        Route::post('/tenants/{tenant}/transfer-ownership', [TenantController::class, 'transferOwnership'])->name('tenants.transfer-ownership');
        Route::post('/tenants/{tenant}/change-plan', [TenantController::class, 'changePlan'])->name('tenants.change-plan');
        Route::post('/tenants/{tenant}/cancel-subscription', [TenantController::class, 'cancelSubscription'])->name('tenants.cancel-subscription');
        Route::get('/tenants/{tenant}/login-as', [TenantController::class, 'loginAs'])->name('tenants.login-as');
        Route::delete('/tenants/{tenant}', [TenantController::class, 'destroy'])->name('tenants.destroy');
    });

    // Dynamic subscription plans (pricing + entitlements).
    Route::middleware('platform.can:Plans')->group(function () {
        Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
        Route::get('/plans/create', [PlanController::class, 'create'])->name('plans.create');
        Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
        Route::get('/plans/{plan}/edit', [PlanController::class, 'edit'])->name('plans.edit');
        Route::put('/plans/{plan}', [PlanController::class, 'update'])->name('plans.update');
        Route::post('/plans/{plan}/toggle', [PlanController::class, 'toggle'])->name('plans.toggle');
        Route::post('/plans/{plan}/duplicate', [PlanController::class, 'duplicate'])->name('plans.duplicate');
        Route::delete('/plans/{plan}', [PlanController::class, 'destroy'])->name('plans.destroy');
    });

    // Read-only platform billing overview + gateway (Stripe/Paddle) setup.
    Route::middleware('platform.can:Billing')->group(function () {
        Route::get('/billing', [BillingOverviewController::class, 'index'])->name('billing.index');
        Route::get('/billing-gateway', [BillingGatewayController::class, 'show'])->name('billing-gateway.show');
        Route::put('/billing-gateway', [BillingGatewayController::class, 'update'])->name('billing-gateway.update');
    });

    // Invoices (platform billing ledger).
    Route::get('/invoices', [InvoiceController::class, 'index'])
        ->middleware('platform.can:Invoices')->name('invoices.index');

    // Tax rules.
    Route::middleware('platform.can:Billing')->group(function () {
        Route::get('/taxes', [TaxController::class, 'index'])->name('taxes.index');
        Route::post('/taxes', [TaxController::class, 'store'])->name('taxes.store');
        Route::delete('/taxes/{taxRate}', [TaxController::class, 'destroy'])->name('taxes.destroy');
        Route::put('/taxes/stripe', [TaxController::class, 'toggleStripeTax'])->name('taxes.stripe');
    });

    // Coupons.
    Route::middleware('platform.can:Coupons')->group(function () {
        Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
        Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::patch('/coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
        Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');
    });

    // Marketing blog — the "Content" permission group.
    Route::middleware('platform.can:Content')->group(function () {
        Route::get('/blog', [BlogPostController::class, 'index'])->name('blog.index');
        Route::get('/blog/create', [BlogPostController::class, 'create'])->name('blog.create');
        Route::post('/blog/upload-image', [BlogPostController::class, 'uploadImage'])->name('blog.upload-image');
        Route::post('/blog', [BlogPostController::class, 'store'])->name('blog.store');
        Route::get('/blog/{post}/edit', [BlogPostController::class, 'edit'])->name('blog.edit');
        // Cover/OG uploads ride the form as multipart, so update is POST+_method.
        Route::post('/blog/{post}', [BlogPostController::class, 'update'])->name('blog.update');
        Route::post('/blog/{post}/toggle', [BlogPostController::class, 'togglePublish'])->name('blog.toggle');
        Route::post('/blog/{post}/duplicate', [BlogPostController::class, 'duplicate'])->name('blog.duplicate');
        Route::delete('/blog/{post}', [BlogPostController::class, 'destroy'])->name('blog.destroy');

        Route::post('/blog-categories', [BlogCategoryController::class, 'store'])->name('blog-categories.store');
        Route::put('/blog-categories/{category}', [BlogCategoryController::class, 'update'])->name('blog-categories.update');
        Route::delete('/blog-categories/{category}', [BlogCategoryController::class, 'destroy'])->name('blog-categories.destroy');

        // Comment moderation.
        Route::get('/blog-comments', [BlogCommentController::class, 'index'])->name('blog-comments.index');
        Route::post('/blog-comments/{comment}/approve', [BlogCommentController::class, 'approve'])->name('blog-comments.approve');
        Route::post('/blog-comments/{comment}/spam', [BlogCommentController::class, 'spam'])->name('blog-comments.spam');
        Route::delete('/blog-comments/{comment}', [BlogCommentController::class, 'destroy'])->name('blog-comments.destroy');
    });

    // Platform configuration (feature flags, webhooks, API keys, notifications,
    // roles, settings) — the "Settings" permission group.
    Route::middleware('platform.can:Settings')->group(function () {
        Route::get('/features', [FeatureFlagController::class, 'index'])->name('features.index');
        Route::post('/features', [FeatureFlagController::class, 'store'])->name('features.store');
        Route::put('/features/{featureFlag}', [FeatureFlagController::class, 'update'])->name('features.update');
        Route::delete('/features/{featureFlag}', [FeatureFlagController::class, 'destroy'])->name('features.destroy');

        Route::get('/webhooks', [WebhookController::class, 'index'])->name('webhooks.index');
        Route::post('/webhooks', [WebhookController::class, 'store'])->name('webhooks.store');
        Route::post('/webhooks/{endpoint}/ping', [WebhookController::class, 'ping'])->name('webhooks.ping');
        Route::delete('/webhooks/{endpoint}', [WebhookController::class, 'destroy'])->name('webhooks.destroy');

        Route::get('/api-keys', [ApiKeyController::class, 'index'])->name('api-keys.index');
        Route::post('/api-keys', [ApiKeyController::class, 'store'])->name('api-keys.store');
        Route::delete('/api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])->name('api-keys.destroy');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::put('/notifications', [NotificationController::class, 'update'])->name('notifications.update');

        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('/roles/{platformRole}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{platformRole}', [RoleController::class, 'destroy'])->name('roles.destroy');

        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::put('/staff/{user}', [StaffController::class, 'update'])->name('staff.update');
        Route::delete('/staff/{user}', [StaffController::class, 'destroy'])->name('staff.destroy');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/logo', [SettingsController::class, 'uploadLogo'])->name('settings.logo');

        Route::get('/settings/email', [EmailSettingsController::class, 'show'])->name('settings.email');
        Route::put('/settings/email', [EmailSettingsController::class, 'update'])->name('settings.email.update');
        Route::put('/settings/email/template', [EmailSettingsController::class, 'updateTemplate'])->name('settings.email.template');
        Route::post('/settings/email/test', [EmailSettingsController::class, 'sendTest'])->name('settings.email.test');

        // AI Assistant (Anthropic) configuration.
        Route::get('/settings/ai', [AiSettingsController::class, 'edit'])->name('settings.ai');
        Route::put('/settings/ai', [AiSettingsController::class, 'update'])->name('settings.ai.update');

        // Web push (VAPID) configuration.
        Route::get('/settings/push', [PushSettingsController::class, 'edit'])->name('settings.push');
        Route::post('/settings/push/generate', [PushSettingsController::class, 'generate'])->name('settings.push.generate');
        Route::put('/settings/push', [PushSettingsController::class, 'update'])->name('settings.push.update');
    });

    // Audit log + system health — the "Logs" permission group.
    Route::middleware('platform.can:Logs')->group(function () {
        Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/system', [SystemHealthController::class, 'index'])->name('system.index');
    });
});

require __DIR__.'/settings.php';

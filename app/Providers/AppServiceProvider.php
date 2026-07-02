<?php

namespace App\Providers;

use App\Listeners\CompleteDonationFromWebhook;
use App\Listeners\SyncConnectedAccountFromWebhook;
use App\Models\Subscription;
use App\Models\SubscriptionItem;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Events\WebhookReceived;
use Stancl\Tenancy\Exceptions\NotASubdomainException;
use Stancl\Tenancy\Middleware\InitializeTenancyBySubdomain;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureTenancy();
        $this->configureBilling();
    }

    /**
     * Wire Cashier to bill the central Tenant model. The subscription models are
     * pinned to the central connection so billing works from tenant subdomains.
     */
    protected function configureBilling(): void
    {
        Cashier::useCustomerModel(Tenant::class);
        Cashier::useSubscriptionModel(Subscription::class);
        Cashier::useSubscriptionItemModel(SubscriptionItem::class);

        // Finalize public donations when Stripe confirms their Checkout session,
        // and keep each tenant's Connect onboarding status in sync.
        Event::listen(WebhookReceived::class, CompleteDonationFromWebhook::class);
        Event::listen(WebhookReceived::class, SyncConnectedAccountFromWebhook::class);
    }

    /**
     * Configure how the global tenancy-identification middleware behaves.
     *
     * InitializeTenancyBySubdomain is registered on the whole `web` group so that
     * *every* web route (including Fortify's auth routes) is tenant-aware. This
     * $onFail callback decides what happens when a tenant can't be resolved:
     *  - On a central domain (localhost / an IP) we get a NotASubdomainException,
     *    which simply means "no tenant here" — continue in the central context.
     *  - Any other identification failure means an unknown subdomain → 404.
     */
    protected function configureTenancy(): void
    {
        InitializeTenancyBySubdomain::$onFail = function ($exception, $request, $next) {
            if ($exception instanceof NotASubdomainException) {
                return $next($request);
            }

            abort(404);
        };
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

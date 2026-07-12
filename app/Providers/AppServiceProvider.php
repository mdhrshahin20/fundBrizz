<?php

namespace App\Providers;

use App\Listeners\CompleteDonationFromWebhook;
use App\Listeners\RecordPlatformInvoiceFromWebhook;
use App\Listeners\SyncConnectedAccountFromWebhook;
use App\Listeners\SyncSubscriptionPlanFromWebhook;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Paddle\Customer as PaddleCustomer;
use App\Models\Paddle\Subscription as PaddleSubscription;
use App\Models\Paddle\SubscriptionItem as PaddleSubscriptionItem;
use App\Models\Paddle\Transaction as PaddleTransaction;
use App\Models\Subscription;
use App\Models\SubscriptionItem;
use App\Models\Tenant;
use App\Models\User;
use App\Observers\UserDirectoryObserver;
use App\Support\Billing\BillingCredentials;
use App\Support\MailSettings;
use App\Support\Webhooks\WebhookDispatcher;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Events\WebhookReceived;
use Laravel\Paddle\Cashier as PaddleCashier;
use Stancl\Tenancy\Exceptions\NotASubdomainException;
use Stancl\Tenancy\Middleware\InitializeTenancyBySubdomain;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Cashier Paddle and Cashier Stripe both auto-register a `cashier.webhook`
        // route at config('cashier.path'), which collide. Disable Paddle's auto
        // route (keeping Stripe's stripe/webhook) — Paddle's webhook is registered
        // manually at /paddle/webhook in routes/web.php.
        PaddleCashier::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureTenancy();
        $this->configureBilling();
        $this->configureWebhooks();

        // Index tenant users centrally so they can sign in from the central login.
        User::observe(UserDirectoryObserver::class);

        // Override Cashier's Stripe/Paddle credentials and the mail transport with
        // the super-admin's in-app settings once the container has fully booted.
        $this->app->booted(function (): void {
            BillingCredentials::apply();
            MailSettings::apply();
        });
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

        // Cashier Paddle runs alongside Stripe: its tables are prefixed `paddle_`
        // (see the paddle_* migration + App\Models\Paddle\* models) so they never
        // collide with the Stripe subscription tables above.
        PaddleCashier::useCustomerModel(PaddleCustomer::class);
        PaddleCashier::useSubscriptionModel(PaddleSubscription::class);
        PaddleCashier::useSubscriptionItemModel(PaddleSubscriptionItem::class);
        PaddleCashier::useTransactionModel(PaddleTransaction::class);

        // Finalize public donations when Stripe confirms their Checkout session,
        // and keep each tenant's Connect onboarding status in sync.
        Event::listen(WebhookReceived::class, CompleteDonationFromWebhook::class);
        Event::listen(WebhookReceived::class, SyncConnectedAccountFromWebhook::class);
        Event::listen(WebhookReceived::class, RecordPlatformInvoiceFromWebhook::class);
        Event::listen(WebhookReceived::class, SyncSubscriptionPlanFromWebhook::class);
    }

    /**
     * Fire tenant outbound webhooks on the domain events they subscribe to.
     * Model events cover every creation path (public, admin, API, import). The
     * dispatcher is a no-op outside tenancy or when no endpoints are configured.
     */
    protected function configureWebhooks(): void
    {
        Donation::created(function (Donation $donation): void {
            $dispatcher = app(WebhookDispatcher::class);
            $dispatcher->donationCreated($donation);

            if ($donation->status === Donation::STATUS_COMPLETED) {
                $dispatcher->donationCompleted($donation);
            }
        });

        Donation::updated(function (Donation $donation): void {
            if ($donation->wasChanged('status') && $donation->status === Donation::STATUS_COMPLETED) {
                app(WebhookDispatcher::class)->donationCompleted($donation);
            }
        });

        Donor::created(function (Donor $donor): void {
            app(WebhookDispatcher::class)->donorCreated($donor);
        });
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

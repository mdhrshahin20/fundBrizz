<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use App\Support\Billing\BillingCredentials;
use App\Support\Billing\PlanProvisioner;
use App\Support\Billing\StripeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Tenant subscription billing. Plans are managed entirely in our app; the gateway
 * (Stripe or Paddle, both on Laravel Cashier) is just the processor. The matching
 * gateway product/price is auto-provisioned from the plan on first checkout — no
 * price ids are ever entered. Tenants subscribe, upgrade/downgrade, and cancel
 * from here.
 */
class BillingController extends Controller
{
    public function show(Request $request, StripeSync $stripeSync): Response
    {
        $tenant = tenant();
        $provider = BillingCredentials::provider();
        $stripe = $provider === 'stripe';
        $configured = $stripe
            ? filled(config('cashier.secret'))
            : filled(config('cashier.api_key')) && filled(config('cashier.seller_id'));

        // Returning from Stripe Checkout — reconcile the new subscription from the
        // API so the plan shows immediately, even before/without a webhook.
        if ($stripe && $configured && $request->query('checkout') === 'success') {
            $stripeSync->reconcile($tenant);
        }

        return Inertia::render('tenant/billing', [
            'provider' => $provider,
            'billingConfigured' => $configured,
            'paddle' => [
                'seller_id' => config('cashier.seller_id'),
                'client_token' => config('cashier.client_side_token'),
                'sandbox' => (bool) config('cashier.sandbox', true),
            ],
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get()->map(fn (Plan $plan) => [
                'id' => $plan->id,
                'name' => $plan->name,
                'description' => $plan->description,
                'price' => $plan->price,
                'currency' => $plan->currency,
                'interval' => $plan->interval,
                'features' => $plan->features ?? [],
                // Any active plan is purchasable once a gateway is configured.
                'purchasable' => $configured,
            ]),
            'subscription' => $this->subscriptionState($tenant, $stripe),
        ]);
    }

    /**
     * Stripe: start a hosted Checkout session for a NEW subscription. The Stripe
     * product & price are auto-created from the plan if they don't exist yet.
     */
    public function checkout(Request $request, PlanProvisioner $provisioner): HttpResponse
    {
        $this->ensureConfigured();
        $tenant = tenant();
        $plan = $this->requestedPlan($request);

        $checkout = $tenant
            ->newSubscription('default', $provisioner->stripePriceId($plan))
            ->checkout([
                'success_url' => $tenant->url('/billing?checkout=success'),
                'cancel_url' => $tenant->url('/billing?checkout=cancelled'),
                'metadata' => ['plan_id' => $plan->id],
            ]);

        return Inertia::location($checkout->url);
    }

    /**
     * Paddle: build the client-side checkout for a NEW subscription (auto-creating
     * the Paddle product & price), returning the overlay options.
     */
    public function paddleCheckout(Plan $plan, PlanProvisioner $provisioner): JsonResponse
    {
        abort_unless(BillingCredentials::provider() === 'paddle', 404);
        $this->ensureConfigured();

        $checkout = tenant()
            ->paddleCheckout($provisioner->paddlePriceId($plan))
            ->returnTo(tenant()->url('/billing?checkout=success'))
            ->customData(['plan_id' => $plan->id, 'subscription_type' => 'default']);

        return response()->json(['options' => $checkout->options()]);
    }

    /**
     * Upgrade or downgrade: swap the active subscription to another plan via the
     * gateway API (prorated). Works for whichever provider the tenant is on.
     */
    public function swap(Request $request, PlanProvisioner $provisioner): RedirectResponse
    {
        $this->ensureConfigured();
        $tenant = tenant();
        $plan = $this->requestedPlan($request);

        if ($tenant->subscribed()) {
            $tenant->subscription('default')->swap($provisioner->stripePriceId($plan));
        } elseif ($tenant->paddleSubscribed()) {
            $tenant->paddleSubscription()->swap($provisioner->paddlePriceId($plan));
        } else {
            throw ValidationException::withMessages(['plan' => 'You have no active subscription to change.']);
        }

        $tenant->forceFill(['plan_id' => $plan->id])->save();

        return back()->with('status', "Your plan was changed to {$plan->name}.");
    }

    /**
     * Cancel the active subscription (at period end) with either provider.
     */
    public function cancel(): RedirectResponse
    {
        $this->ensureConfigured();
        $tenant = tenant();

        if ($tenant->subscribed()) {
            $tenant->subscription('default')->cancel();
        } elseif ($tenant->paddleSubscribed()) {
            $tenant->paddleSubscription()->cancel();
        }

        return back()->with('status', 'Your subscription will end at the close of the billing period.');
    }

    /**
     * Stripe: send the tenant to the hosted billing portal.
     */
    public function portal(): RedirectResponse
    {
        $this->ensureConfigured();
        $tenant = tenant();

        if (! $tenant->hasStripeId()) {
            return back()->with('status', 'You have no billing history yet.');
        }

        return $tenant->redirectToBillingPortal($tenant->url('/billing'));
    }

    private function requestedPlan(Request $request): Plan
    {
        // NB: resolve via the Plan model (central connection) — an `exists:plans`
        // validation rule would query the *tenant* DB, which has no plans table.
        $request->validate(['plan' => ['required', 'string']]);

        $plan = Plan::query()
            ->where('id', $request->string('plan')->toString())
            ->where('is_active', true)
            ->first();

        if ($plan === null) {
            throw ValidationException::withMessages(['plan' => 'That plan is not available.']);
        }

        return $plan;
    }

    /**
     * @return array<string, mixed>
     */
    private function subscriptionState(Tenant $tenant, bool $stripe): array
    {
        $subscription = $stripe ? $tenant->subscription() : $tenant->paddleSubscription();

        return [
            'active' => $tenant->hasActiveSubscription(),
            'on_trial' => $tenant->onGenericTrial() || $tenant->onTrial(),
            'on_grace_period' => (bool) $subscription?->onGracePeriod(),
            'canceled' => (bool) $subscription?->canceled(),
            'status' => $stripe ? $subscription?->stripe_status : $subscription?->status,
            'plan_id' => $tenant->plan_id,
            'trial_ends_at' => $tenant->trial_ends_at,
            'ends_at' => $subscription?->ends_at,
            'card_last_four' => $tenant->pm_last_four,
        ];
    }

    private function ensureConfigured(): void
    {
        $configured = BillingCredentials::provider() === 'stripe'
            ? filled(config('cashier.secret'))
            : filled(config('cashier.api_key'));

        if (! $configured) {
            throw ValidationException::withMessages([
                'plan' => 'Billing is not configured. Set the gateway keys in the platform admin.',
            ]);
        }
    }
}

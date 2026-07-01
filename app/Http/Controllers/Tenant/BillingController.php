<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class BillingController extends Controller
{
    /**
     * Show the current billing status and available plans.
     */
    public function show(): Response
    {
        $tenant = tenant();
        $subscription = $tenant->subscription();

        return Inertia::render('tenant/billing', [
            'billingConfigured' => filled(config('cashier.secret')),
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get()->map(fn (Plan $plan) => [
                'id' => $plan->id,
                'name' => $plan->name,
                'description' => $plan->description,
                'price' => $plan->price,
                'currency' => $plan->currency,
                'interval' => $plan->interval,
                'features' => $plan->features ?? [],
                'purchasable' => filled($plan->stripe_price_id),
            ]),
            'subscription' => [
                'active' => $tenant->subscribed(),
                'on_trial' => $tenant->onGenericTrial() || $tenant->onTrial(),
                'on_grace_period' => (bool) $subscription?->onGracePeriod(),
                'canceled' => (bool) $subscription?->canceled(),
                'status' => $subscription?->stripe_status,
                'plan_id' => $tenant->plan_id,
                'trial_ends_at' => $tenant->trial_ends_at,
                'ends_at' => $subscription?->ends_at,
                'card_last_four' => $tenant->pm_last_four,
            ],
        ]);
    }

    /**
     * Start a Stripe Checkout session for the selected plan.
     */
    public function checkout(Request $request): HttpResponse
    {
        $this->ensureBillingConfigured();

        $data = $request->validate([
            'plan' => ['required', 'string', 'exists:plans,id'],
        ]);

        $plan = Plan::where('id', $data['plan'])->firstOrFail();

        if (blank($plan->stripe_price_id)) {
            throw ValidationException::withMessages([
                'plan' => 'This plan is not available for purchase yet.',
            ]);
        }

        $tenant = tenant();

        $checkout = $tenant
            ->newSubscription('default', $plan->stripe_price_id)
            ->checkout([
                'success_url' => $tenant->url('/billing?checkout=success'),
                'cancel_url' => $tenant->url('/billing?checkout=cancelled'),
                'metadata' => ['plan_id' => $plan->id],
            ]);

        // The browser must leave for Stripe's hosted checkout; Inertia::location
        // turns this into a client-side full-page redirect (X-Inertia-Location).
        return Inertia::location($checkout->url);
    }

    /**
     * Send the tenant to the Stripe-hosted billing portal.
     */
    public function portal(): RedirectResponse
    {
        $this->ensureBillingConfigured();

        $tenant = tenant();

        if (! $tenant->hasStripeId()) {
            return back()->with('status', 'You have no billing history yet.');
        }

        return $tenant->redirectToBillingPortal($tenant->url('/billing'));
    }

    private function ensureBillingConfigured(): void
    {
        if (blank(config('cashier.secret'))) {
            throw ValidationException::withMessages([
                'plan' => 'Billing is not configured. Set your Stripe keys in the environment.',
            ]);
        }
    }
}

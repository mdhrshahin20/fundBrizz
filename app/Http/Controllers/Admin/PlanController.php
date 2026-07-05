<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlanRequest;
use App\Http\Requests\UpdatePlanRequest;
use App\Models\Plan;
use App\Support\Billing\PlanProvisioner;
use App\Support\PlanFeatures;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Super-admin management of the platform's subscription plans (central DB).
 * Plans are fully dynamic: pricing, trial length, marketing features, and the
 * entitlements (feature flags, usage limits, gated permissions) are all editable.
 */
class PlanController extends Controller
{
    public function index(): Response
    {
        $plans = Plan::withCount('tenants')->orderBy('sort_order')->get()->map(fn (Plan $plan) => [
            'id' => $plan->id,
            'name' => $plan->name,
            'price' => $plan->price,
            'currency' => $plan->currency,
            'interval' => $plan->interval,
            'is_active' => $plan->is_active,
            'tenants_count' => $plan->tenants_count,
        ]);

        return Inertia::render('admin/plans/index', [
            'plans' => $plans,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/plans/form', [
            'plan' => null,
            'catalogue' => $this->catalogue(),
        ]);
    }

    public function store(StorePlanRequest $request): RedirectResponse
    {
        $attributes = $request->planAttributes();
        $attributes['id'] = $this->uniqueSlug($attributes['name']);

        Plan::create($attributes);

        return redirect()
            ->route('admin.plans.index')
            ->with('status', "Plan \"{$attributes['name']}\" created.");
    }

    public function edit(Plan $plan): Response
    {
        return Inertia::render('admin/plans/form', [
            'plan' => [
                'id' => $plan->id,
                'name' => $plan->name,
                'description' => $plan->description,
                'price' => $plan->price / 100,
                'currency' => $plan->currency,
                'interval' => $plan->interval,
                'trial_days' => $plan->trial_days,
                'features' => $plan->features ?? [],
                'flags' => $plan->entitlements['flags'] ?? [],
                'limits' => $plan->entitlements['limits'] ?? [],
                'permissions' => $plan->gatedPermissions(),
                'is_active' => $plan->is_active,
                'sort_order' => $plan->sort_order,
            ],
            'catalogue' => $this->catalogue(),
        ]);
    }

    public function update(UpdatePlanRequest $request, Plan $plan, PlanProvisioner $provisioner): RedirectResponse
    {
        $attributes = $request->planAttributes();

        // Gateway prices are immutable — if the pricing changed, drop the cached
        // ids so a fresh price is auto-provisioned on the next checkout.
        $pricingChanged = (int) $attributes['price'] !== $plan->price
            || $attributes['currency'] !== $plan->currency
            || $attributes['interval'] !== $plan->interval;

        $plan->update($attributes);

        if ($pricingChanged) {
            $provisioner->reset($plan);
        }

        return redirect()
            ->route('admin.plans.index')
            ->with('status', "Plan \"{$plan->name}\" updated.");
    }

    /**
     * Flip a plan's active state (activates/deactivates it in tenant checkout).
     */
    public function toggle(Plan $plan): RedirectResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        return back()->with('status', $plan->is_active
            ? "{$plan->name} activated."
            : "{$plan->name} deactivated.");
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->tenants()->exists()) {
            return back()->with('status', 'Cannot delete a plan that still has workspaces on it. Deactivate it instead.');
        }

        $plan->delete();

        return redirect()
            ->route('admin.plans.index')
            ->with('status', "Plan \"{$plan->name}\" deleted.");
    }

    /**
     * The catalogue of entitlement building blocks the plan editor renders:
     * flag keys+labels, limit keys+labels, and gateable permissions.
     *
     * @return array<string, mixed>
     */
    private function catalogue(): array
    {
        return [
            'flags' => collect(PlanFeatures::flags())
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values(),
            'limits' => collect(PlanFeatures::limits())
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values(),
            'permissions' => collect(PlanFeatures::gatedPermissions())
                ->map(fn (string $key) => ['key' => $key, 'label' => Str::headline($key)])
                ->values(),
        ];
    }

    /**
     * Build a URL-safe, unique slug id from the plan name.
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'plan';
        $slug = $base;
        $suffix = 2;

        while (Plan::whereKey($slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}

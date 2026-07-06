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
            'monthly_price' => $plan->monthly_price,
            'yearly_price' => $plan->yearly_price,
            'lifetime_price' => $plan->lifetime_price,
            'is_active' => $plan->is_active,
            'is_popular' => $plan->is_popular,
            'is_recommended' => $plan->is_recommended,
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
                'monthly_price' => $this->majorUnits($plan->monthly_price),
                'yearly_price' => $this->majorUnits($plan->yearly_price),
                'lifetime_price' => $this->majorUnits($plan->lifetime_price),
                'currency' => $plan->currency,
                'trial_days' => $plan->trial_days,
                'features' => $plan->features ?? [],
                'flags' => $plan->entitlements['flags'] ?? [],
                'limits' => $plan->entitlements['limits'] ?? [],
                'permissions' => $plan->gatedPermissions(),
                'is_active' => $plan->is_active,
                'is_popular' => $plan->is_popular,
                'is_recommended' => $plan->is_recommended,
                'sort_order' => $plan->sort_order,
            ],
            'catalogue' => $this->catalogue(),
        ]);
    }

    public function update(UpdatePlanRequest $request, Plan $plan, PlanProvisioner $provisioner): RedirectResponse
    {
        $attributes = $request->planAttributes();

        // Gateway prices are immutable — if any price/currency changed, drop the
        // cached ids so fresh prices are auto-provisioned on the next checkout.
        $pricingChanged = $attributes['currency'] !== $plan->currency
            || (int) $attributes['monthly_price'] !== (int) $plan->monthly_price
            || (int) $attributes['yearly_price'] !== (int) $plan->yearly_price
            || (int) $attributes['lifetime_price'] !== (int) $plan->lifetime_price;

        $plan->update($attributes);

        if ($pricingChanged) {
            $provisioner->reset($plan);
        }

        return redirect()
            ->route('admin.plans.index')
            ->with('status', "Plan \"{$plan->name}\" updated.");
    }

    /**
     * Duplicate a plan into a new inactive draft (fresh slug, no gateway ids, no
     * workspaces) opened straight in the editor.
     */
    public function duplicate(Plan $plan): RedirectResponse
    {
        $copy = $plan->replicate([
            'stripe_price_id', 'stripe_product_id',
            'paddle_price_id', 'paddle_product_id', 'gateway_prices',
        ]);
        $copy->name = "{$plan->name} (Copy)";
        $copy->id = $this->uniqueSlug($copy->name);
        $copy->is_active = false;
        $copy->is_popular = false;
        $copy->is_recommended = false;
        $copy->save();

        return redirect()
            ->route('admin.plans.edit', $copy)
            ->with('status', "Duplicated \"{$plan->name}\". Review and activate the copy.");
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
            'limits' => collect(PlanFeatures::limitMeta())
                ->map(fn (array $meta, string $key) => ['key' => $key, 'label' => $meta['label'], 'unit' => $meta['unit']])
                ->values(),
            'permissions' => collect(PlanFeatures::gatedPermissions())
                ->map(fn (string $key) => ['key' => $key, 'label' => Str::headline($key)])
                ->values(),
        ];
    }

    /**
     * Convert a cents value to major units for the editor (null stays null).
     */
    private function majorUnits(?int $cents): ?float
    {
        return $cents === null ? null : $cents / 100;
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

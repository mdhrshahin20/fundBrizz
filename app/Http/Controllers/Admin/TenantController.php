<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Donor;
use App\Models\Plan;
use App\Models\PlatformInvoice;
use App\Models\Tenant;
use App\Models\User;
use App\Support\ActivationChecklist;
use App\Support\Audit;
use App\Support\Billing\BillingState;
use App\Support\BusinessProfile;
use App\Support\PlanFeatures;
use App\Support\PlatformSettings;
use App\Support\Regions;
use App\Support\RolesAndPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Cashier\Cashier;
use Stancl\Tenancy\Database\Models\ImpersonationToken;
use Throwable;

class TenantController extends Controller
{
    /**
     * List every tenant on the platform (central data).
     */
    public function index(): Response
    {
        // @phpstan-ignore-next-line argument.type (stancl's TenantCollection isn't generically typed as <Tenant>)
        $tenants = Tenant::with('plan')->latest()->get()->map(fn (Tenant $tenant): array => [
            'id' => $tenant->getTenantKey(),
            'name' => $tenant->name,
            'hostname' => $tenant->hostname(),
            'url' => $tenant->url(),
            'owner_email' => $tenant->owner_email,
            'plan' => $tenant->plan?->name,
            'subscribed' => $tenant->subscribed(),
            'on_trial' => $tenant->onGenericTrial(),
            'suspended' => $tenant->isSuspended(),
            'created_at' => $tenant->created_at->toDateString(),
        ])->all();

        return Inertia::render('admin/tenants', [
            'tenants' => $tenants,
        ]);
    }

    /**
     * A single tenant's detail: owner, plan, subscription, and resource usage
     * measured against the plan's limits (read-only insight for support).
     */
    public function show(Tenant $tenant): Response
    {
        $subscription = $tenant->subscription();

        // Counts + the member roster (for the transfer-ownership picker) + the
        // activation checklist, read from inside the tenant database.
        [$memberCount, $campaignCount, $donorCount, $members, $checklist] = $tenant->run(function () use ($tenant): array {
            return [
                User::count(),
                Campaign::count(),
                Donor::count(),
                User::query()->orderBy('name')->get()->map(fn (User $u): array => [
                    'id' => $u->getKey(),
                    'name' => $u->name,
                    'email' => $u->email,
                    'role' => $u->getRoleNames()->first(),
                ])->all(),
                ActivationChecklist::for($tenant),
            ];
        });

        return Inertia::render('admin/tenant-detail', [
            'tenant' => [
                'id' => $tenant->getTenantKey(),
                'name' => $tenant->name,
                'hostname' => $tenant->hostname(),
                'url' => $tenant->url(),
                'owner_name' => $tenant->owner_name,
                'owner_email' => $tenant->owner_email,
                'phone' => $tenant->phone,
                'country' => $tenant->country,
                'timezone' => $tenant->timezone,
                'language' => $tenant->language,
                'currency' => $tenant->currency,
                'suspended' => $tenant->isSuspended(),
                'created_at' => $tenant->created_at->toDateString(),
                'trial_ends_at' => $tenant->trial_ends_at?->toDateString(),
            ],
            'plan' => $tenant->plan ? [
                'id' => $tenant->plan->id,
                'name' => $tenant->plan->name,
            ] : null,
            'plans' => Plan::query()->orderBy('sort_order')->get(['id', 'name'])->all(),
            'members' => $members,
            'subscription' => [
                'active' => $tenant->subscribed(),
                'on_trial' => $tenant->onGenericTrial(),
                'on_grace_period' => (bool) $subscription?->onGracePeriod(),
                'canceled' => (bool) $subscription?->canceled(),
                'status' => $subscription?->stripe_status,
                'ends_at' => $subscription?->ends_at?->toDateString(),
            ],
            'billing' => BillingState::for($tenant),
            'invoices' => PlatformInvoice::query()
                ->where('tenant_id', $tenant->getTenantKey())
                ->latest()
                ->take(10)
                ->get()
                ->map(fn (PlatformInvoice $i): array => [
                    'number' => $i->number,
                    'total' => $i->total,
                    'currency' => $i->currency,
                    'status' => $i->status,
                    'date' => ($i->paid_at ?? $i->created_at)?->toDateString(),
                ])->all(),
            'activity' => AuditLog::query()
                ->where('module', 'tenants')
                ->where('subject', $tenant->name)
                ->latest()
                ->take(15)
                ->get()
                ->map(fn (AuditLog $a): array => [
                    'action' => $a->action,
                    'actor' => $a->actor_name,
                    'at' => $a->created_at->diffForHumans(),
                ])->all(),
            'usage' => [
                'members' => ['used' => $memberCount, 'limit' => $tenant->planLimit(PlanFeatures::LIMIT_MEMBERS)],
                'campaigns' => ['used' => $campaignCount, 'limit' => $tenant->planLimit(PlanFeatures::LIMIT_CAMPAIGNS)],
                'donors' => ['used' => $donorCount, 'limit' => $tenant->planLimit(PlanFeatures::LIMIT_DONORS)],
            ],
            'onboarding' => $this->onboardingSummary($tenant, $checklist),
            'flags' => collect(PlanFeatures::flags())
                ->map(fn (string $label, string $key) => [
                    'key' => $key,
                    'label' => $label,
                    'enabled' => $tenant->planAllows($key),
                ])
                ->values(),
        ]);
    }

    /**
     * Everything the tenant answered / configured during onboarding, surfaced
     * read-only to platform staff: business discovery, branding, custom domain,
     * and the activation-checklist state.
     *
     * @param  array{items: list<array{key: string, label: string, description: string, done: bool, href: string|null}>, completed: int, total: int, percent: int, done: bool}  $checklist
     * @return array<string, mixed>
     */
    private function onboardingSummary(Tenant $tenant, array $checklist): array
    {
        $onboardedAt = $tenant->getAttribute('onboarded_at');
        $country = is_string($tenant->country) ? $tenant->country : null;
        $language = is_string($tenant->language) ? $tenant->language : null;

        return [
            'completed' => $tenant->isOnboarded(),
            'completed_at' => is_string($onboardedAt) ? Carbon::parse($onboardedAt)->toDateString() : null,
            'discovery' => [
                ['label' => 'Organization type', 'value' => BusinessProfile::label($tenant->getAttribute('org_type'))],
                ['label' => 'Team size', 'value' => BusinessProfile::label($tenant->getAttribute('team_size'))],
                ['label' => 'Expected to raise', 'value' => BusinessProfile::label($tenant->getAttribute('expected_raise'))],
                ['label' => 'Heard about us via', 'value' => BusinessProfile::label($tenant->getAttribute('referral_source'))],
                ['label' => 'Country', 'value' => $country ? (Regions::countries()[$country] ?? $country) : 'Unknown'],
                ['label' => 'Language', 'value' => $language ? (Regions::languages()[$language] ?? $language) : 'Unknown'],
            ],
            'branding' => [
                'primary_color' => $tenant->primaryColor(),
                'secondary_color' => $tenant->secondaryColor(),
                'font' => $tenant->fontKey(),
                'dark_mode' => $tenant->darkMode(),
                'logo_url' => $tenant->logoUrl(),
            ],
            'domain' => [
                'custom_domain' => $tenant->customDomain(),
                'status' => $tenant->customDomainStatus(),
            ],
            'checklist' => $checklist,
        ];
    }

    /**
     * Update a customer's contact profile (denormalised central fields the
     * operator can correct).
     */
    public function updateProfile(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'owner_name' => ['nullable', 'string', 'max:120'],
            'owner_email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'country' => ['nullable', 'string', 'max:2'],
            'language' => ['nullable', 'string', 'max:10'],
        ]);

        $tenant->update([
            'name' => $data['name'],
            'owner_name' => $data['owner_name'] ?? null,
            'owner_email' => $data['owner_email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'country' => $data['country'] ? strtoupper($data['country']) : null,
            'language' => $data['language'] ?? null,
        ]);

        Audit::record('tenant.profile_updated', 'tenants', $data['name']);

        return back()->with('status', 'Customer profile updated.');
    }

    /**
     * Transfer workspace ownership to another of its members: promote the target
     * to Owner, demote the previous owner to Admin, and repoint the central
     * owner contact fields.
     */
    public function transferOwnership(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $currentOwnerEmail = $tenant->owner_email;

        $newOwner = $tenant->run(function () use ($data, $currentOwnerEmail): ?array {
            $target = User::query()->where('email', $data['email'])->first();

            if ($target === null) {
                return null;
            }

            if ($currentOwnerEmail !== null) {
                $previous = User::query()->where('email', $currentOwnerEmail)->first();
                if ($previous !== null && $previous->getKey() !== $target->getKey()) {
                    $previous->syncRoles([RolesAndPermissions::ADMIN]);
                }
            }

            $target->syncRoles([RolesAndPermissions::OWNER]);

            return ['name' => $target->name, 'email' => $target->email];
        });

        if ($newOwner === null) {
            return back()->withErrors(['email' => 'No member with that email exists in this workspace.']);
        }

        $tenant->update(['owner_name' => $newOwner['name'], 'owner_email' => $newOwner['email']]);

        Audit::record('tenant.ownership_transferred', 'tenants', $tenant->name, ['owner' => $newOwner['email']]);

        return back()->with('status', "Ownership transferred to {$newOwner['name']}.");
    }

    /**
     * Operator override: assign (or clear) a customer's plan directly, without a
     * gateway checkout — for comps, migrations, or manual adjustments.
     */
    public function changePlan(Request $request, Tenant $tenant): RedirectResponse
    {
        // Treat a blank selection as "no plan" so the exists rule is skipped.
        $request->merge(['plan_id' => $request->input('plan_id') ?: null]);

        $data = $request->validate([
            'plan_id' => ['nullable', 'string', Rule::exists('plans', 'id')],
        ]);

        $tenant->update(['plan_id' => $data['plan_id'] ?? null]);

        Audit::record('tenant.plan_changed', 'tenants', $tenant->name, ['plan_id' => $data['plan_id'] ?: null]);

        return back()->with('status', 'Plan updated.');
    }

    /**
     * Operator-initiated cancellation of a customer's active subscription (either
     * gateway), at period end. Guarded so a gateway error surfaces as a message.
     */
    public function cancelSubscription(Tenant $tenant): RedirectResponse
    {
        try {
            if ($tenant->subscribed()) {
                $tenant->subscription('default')->cancel();
            } elseif ($tenant->paddleSubscribed()) {
                $tenant->paddleSubscription()->cancel();
            } else {
                return back()->with('status', 'This customer has no active subscription.');
            }
        } catch (Throwable $e) {
            report($e);

            return back()->with('status', 'Could not cancel: '.$e->getMessage());
        }

        Audit::record('tenant.subscription_canceled', 'tenants', $tenant->name);

        return back()->with('status', 'Subscription will end at the close of the billing period.');
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['suspended_at' => now()]);

        Audit::record('tenant.suspended', 'tenants', $tenant->name);

        return back()->with('status', "{$tenant->name} suspended.");
    }

    public function unsuspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['suspended_at' => null]);

        Audit::record('tenant.reactivated', 'tenants', $tenant->name);

        return back()->with('status', "{$tenant->name} reactivated.");
    }

    /**
     * Support action: restart a workspace's trial and reactivate it.
     */
    public function resetTrial(Tenant $tenant): RedirectResponse
    {
        $days = PlatformSettings::int('default_trial_days') ?: 14;

        $tenant->update([
            'trial_ends_at' => now()->addDays($days),
            'suspended_at' => null,
        ]);

        Audit::record('tenant.trial_reset', 'tenants', $tenant->name, ['trial_days' => $days]);

        return back()->with('status', "Trial reset to {$days} days for {$tenant->name}.");
    }

    /**
     * Operator action: refund a workspace's most recent Stripe charge. Guarded so
     * a gateway/API error surfaces as a flash message rather than a 500.
     */
    public function refund(Tenant $tenant): RedirectResponse
    {
        if (! $tenant->hasStripeId()) {
            return back()->with('status', 'This workspace has no Stripe payments to refund.');
        }

        try {
            $stripe = Cashier::stripe();
            $response = $stripe->invoices->all(['customer' => $tenant->stripe_id, 'limit' => 1, 'status' => 'paid'])->toArray();
            $invoice = $response['data'][0] ?? null;
            $paymentIntent = is_array($invoice) ? ($invoice['payment_intent'] ?? null) : null;

            if (! is_string($paymentIntent) || $paymentIntent === '') {
                return back()->with('status', 'No paid charge was found to refund.');
            }

            $stripe->refunds->create(['payment_intent' => $paymentIntent]);
        } catch (Throwable $e) {
            report($e);

            return back()->with('status', 'Refund could not be processed: '.$e->getMessage());
        }

        Audit::record('tenant.refunded', 'tenants', $tenant->name);

        return back()->with('status', "Latest charge refunded for {$tenant->name}.");
    }

    /**
     * Log in as a tenant's owner via a one-time impersonation token.
     */
    public function loginAs(Tenant $tenant): RedirectResponse
    {
        $ownerId = $tenant->run(function () {
            return User::role(RolesAndPermissions::OWNER)->value('id')
                ?? User::query()->min('id');
        });

        if (! $ownerId) {
            return back()->with('status', 'This workspace has no users to impersonate.');
        }

        $token = ImpersonationToken::create([
            'tenant_id' => $tenant->getTenantKey(),
            'user_id' => (string) $ownerId,
            'redirect_url' => '/dashboard',
            'auth_guard' => 'web',
        ]);

        return redirect()->away($tenant->url('/welcome/'.$token->token));
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $name = $tenant->name;
        $tenant->delete();

        Audit::record('tenant.deleted', 'tenants', $name);

        return back()->with('status', 'Workspace permanently deleted.');
    }
}

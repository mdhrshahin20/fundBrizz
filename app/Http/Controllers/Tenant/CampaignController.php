<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCampaignRequest;
use App\Http\Requests\UpdateCampaignRequest;
use App\Models\Campaign;
use App\Models\Donation;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manage the current tenant's fundraising campaigns. Every query runs against
 * the tenant database; authorization is enforced by the spatie permissions
 * seeded into that database (see the `can:` route middleware). Monetary amounts
 * are stored in minor units (cents) and exchanged with the form in dollars.
 */
class CampaignController extends Controller
{
    public function index(Request $request): Response
    {
        $campaigns = Campaign::query()
            ->withSum(['donations as raised' => $this->completedDonations()], 'amount')
            ->withCount(['donations as donations_count' => $this->completedDonations()])
            ->latest()
            ->get()
            ->map(fn (Campaign $campaign): array => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'slug' => $campaign->slug,
                'summary' => $campaign->summary,
                'status' => $campaign->status,
                'goal_amount' => $campaign->goal_amount,
                'currency' => $campaign->currency,
                'raised' => (int) ($campaign->getAttribute('raised') ?? 0),
                'donations_count' => (int) $campaign->getAttribute('donations_count'),
                'deadline' => $campaign->deadline?->toDateString(),
            ]);

        return Inertia::render('tenant/campaigns/index', [
            'campaigns' => $campaigns,
            'can' => [
                'create' => $request->user()->can(RolesAndPermissions::CAMPAIGNS_CREATE),
                'update' => $request->user()->can(RolesAndPermissions::CAMPAIGNS_UPDATE),
                'delete' => $request->user()->can(RolesAndPermissions::CAMPAIGNS_DELETE),
            ],
            'usage' => [
                'campaigns' => Campaign::count(),
                'campaigns_limit' => tenant()->planLimit(PlanFeatures::LIMIT_CAMPAIGNS),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('tenant/campaigns/form', [
            'campaign' => null,
        ]);
    }

    public function store(StoreCampaignRequest $request): RedirectResponse
    {
        // Enforce the plan's campaign cap (null == unlimited).
        if (! tenant()->withinLimit(PlanFeatures::LIMIT_CAMPAIGNS, Campaign::count())) {
            throw ValidationException::withMessages([
                'title' => 'Your plan has reached its campaign limit. Upgrade to create more.',
            ]);
        }

        $data = $request->validated();

        $campaign = Campaign::create([
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['title']),
            'summary' => $data['summary'] ?? null,
            'story' => $data['story'] ?? null,
            'goal_amount' => $this->toCents($data['goal_amount']),
            'currency' => strtoupper($data['currency']),
            'status' => $data['status'],
            'deadline' => $data['deadline'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('tenant.campaigns.index')
            ->with('status', "Campaign \"{$campaign->title}\" created.");
    }

    public function edit(Campaign $campaign): Response
    {
        return Inertia::render('tenant/campaigns/form', [
            'campaign' => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'slug' => $campaign->slug,
                'summary' => $campaign->summary,
                'story' => $campaign->story,
                // Present the stored cents as dollars for the form.
                'goal_amount' => $campaign->goal_amount / 100,
                'currency' => $campaign->currency,
                'status' => $campaign->status,
                'deadline' => $campaign->deadline?->toDateString(),
            ],
        ]);
    }

    public function update(UpdateCampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        $data = $request->validated();

        $campaign->update([
            'title' => $data['title'],
            'summary' => $data['summary'] ?? null,
            'story' => $data['story'] ?? null,
            'goal_amount' => $this->toCents($data['goal_amount']),
            'currency' => strtoupper($data['currency']),
            'status' => $data['status'],
            'deadline' => $data['deadline'] ?? null,
        ]);

        return redirect()->route('tenant.campaigns.index')
            ->with('status', "Campaign \"{$campaign->title}\" updated.");
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        $campaign->delete();

        return back()->with('status', 'Campaign deleted.');
    }

    /**
     * Scope callback that limits a donations relation to completed gifts.
     *
     * @return \Closure(Builder<Donation>): void
     */
    private function completedDonations(): \Closure
    {
        return function (Builder $query): void {
            $query->where('status', Donation::STATUS_COMPLETED);
        };
    }

    /**
     * Convert a dollar amount from the form into integer cents.
     */
    private function toCents(mixed $dollars): int
    {
        return (int) round(((float) $dollars) * 100);
    }

    /**
     * Build a URL-safe slug for the title that is unique within the tenant.
     */
    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'campaign';
        $slug = $base;
        $suffix = 2;

        while (Campaign::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}

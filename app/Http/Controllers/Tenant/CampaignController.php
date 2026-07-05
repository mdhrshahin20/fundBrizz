<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCampaignRequest;
use App\Http\Requests\UpdateCampaignRequest;
use App\Models\Campaign;
use App\Models\CampaignUpdate;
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
            'scheduled_for' => $data['scheduled_for'] ?? null,
            'faq' => $data['faq'] ?? [],
            'deadline' => $data['deadline'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('tenant.campaigns.index')
            ->with('status', "Campaign \"{$campaign->title}\" created.");
    }

    /**
     * Duplicate a campaign into a fresh draft (new id + slug, no donations) and
     * open it in the editor.
     */
    public function clone(Request $request, Campaign $campaign): RedirectResponse
    {
        if (! tenant()->withinLimit(PlanFeatures::LIMIT_CAMPAIGNS, Campaign::count())) {
            throw ValidationException::withMessages([
                'title' => 'Your plan has reached its campaign limit. Upgrade to duplicate more.',
            ]);
        }

        $title = $campaign->title.' (copy)';

        $copy = Campaign::create([
            'title' => $title,
            'slug' => $this->uniqueSlug($title),
            'summary' => $campaign->summary,
            'story' => $campaign->story,
            'goal_amount' => $campaign->goal_amount,
            'currency' => $campaign->currency,
            'status' => Campaign::STATUS_DRAFT,
            'deadline' => $campaign->deadline,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('tenant.campaigns.edit', $copy)
            ->with('status', 'Campaign duplicated — here’s your draft copy.');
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
                'scheduled_for' => $campaign->scheduled_for?->format('Y-m-d\TH:i'),
                'faq' => $campaign->faq ?? [],
                'deadline' => $campaign->deadline?->toDateString(),
            ],
            'updates' => $campaign->updates()
                ->latest()
                ->get()
                ->map(fn (CampaignUpdate $update): array => [
                    'id' => $update->id,
                    'title' => $update->title,
                    'body' => $update->body,
                    'posted_at' => $update->created_at->toDateString(),
                ]),
        ]);
    }

    public function update(UpdateCampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        $data = $request->validated();

        $campaign->update($this->editableAttributes($data));

        return redirect()->route('tenant.campaigns.index')
            ->with('status', "Campaign \"{$campaign->title}\" updated.");
    }

    /**
     * Debounced save from the editor. Persists without a redirect or flash so the
     * editor stays put; the frontend shows its own "Saved" indicator.
     */
    public function autosave(UpdateCampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        $campaign->update($this->editableAttributes($request->validated()));

        return back();
    }

    /**
     * The campaign fields editable from the form (shared by update + autosave).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function editableAttributes(array $data): array
    {
        return [
            'title' => $data['title'],
            'summary' => $data['summary'] ?? null,
            'story' => $data['story'] ?? null,
            'goal_amount' => $this->toCents($data['goal_amount']),
            'currency' => strtoupper($data['currency']),
            'status' => $data['status'],
            'scheduled_for' => $data['scheduled_for'] ?? null,
            'faq' => $data['faq'] ?? [],
            'deadline' => $data['deadline'] ?? null,
        ];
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

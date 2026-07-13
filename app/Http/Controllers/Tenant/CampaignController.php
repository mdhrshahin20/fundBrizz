<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCampaignRequest;
use App\Http\Requests\UpdateCampaignRequest;
use App\Models\Campaign;
use App\Models\CampaignUpdate;
use App\Models\CampaignVisit;
use App\Models\Donation;
use App\Support\Ai\AiClient;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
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
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();
        $sort = $request->string('sort')->toString() ?: 'recent';

        $campaigns = Campaign::query()
            ->withSum(['donations as raised' => $this->completedDonations()], 'amount')
            ->withCount(['donations as donations_count' => $this->completedDonations()])
            ->when($search !== '', function ($q) use ($search) {
                $term = '%'.$search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('title', 'like', $term)
                    ->orWhere('summary', 'like', $term));
            })
            ->when(in_array($status, Campaign::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->orderBy(...$this->campaignSort($sort))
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
                'image_url' => $campaign->imageUrl(),
                'template' => $campaign->template,
            ]);

        return Inertia::render('tenant/campaigns/index', [
            'campaigns' => $campaigns,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'sort' => $sort,
            ],
            'stats' => [
                'raised' => (int) Campaign::query()
                    ->withSum(['donations as raised' => $this->completedDonations()], 'amount')
                    ->get()
                    ->sum(fn (Campaign $c) => (int) ($c->getAttribute('raised') ?? 0)),
                'active' => Campaign::query()->where('status', Campaign::STATUS_ACTIVE)->count(),
                'total' => Campaign::count(),
            ],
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

    /**
     * Map a campaign sort key to an [column, direction] pair.
     *
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    private function campaignSort(string $sort): array
    {
        return match ($sort) {
            'raised' => ['raised', 'desc'],
            'goal' => ['goal_amount', 'desc'],
            'ending' => ['deadline', 'asc'],
            default => ['created_at', 'desc'],
        };
    }

    public function create(): Response
    {
        return Inertia::render('tenant/campaigns/form', [
            'campaign' => null,
            'aiAvailable' => app(AiClient::class)->available(),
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
            'template' => $data['template'] ?? 'classic',
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'scheduled_for' => $data['scheduled_for'] ?? null,
            'faq' => $data['faq'] ?? [],
            'deadline' => $data['deadline'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        // A cover image may accompany the create form (multipart).
        if ($request->hasFile('image')) {
            $this->storeImage($request, $campaign);
        }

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
                'template' => $campaign->template,
                'meta_title' => $campaign->meta_title,
                'meta_description' => $campaign->meta_description,
                'image_url' => $campaign->imageUrl(),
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
            'aiAvailable' => app(AiClient::class)->available(),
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
            'template' => $data['template'] ?? 'classic',
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'scheduled_for' => $data['scheduled_for'] ?? null,
            'faq' => $data['faq'] ?? [],
            'deadline' => $data['deadline'] ?? null,
        ];
    }

    /**
     * Replace a campaign's cover image (edit-mode uploader). Stored on the shared
     * `campaigns` disk, namespaced by tenant id.
     */
    public function uploadImage(Request $request, Campaign $campaign): RedirectResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $this->storeImage($request, $campaign);

        return back()->with('status', 'Cover image updated.');
    }

    /**
     * Remove a campaign's cover image.
     */
    public function destroyImage(Campaign $campaign): RedirectResponse
    {
        $this->deleteImage($campaign);
        $campaign->update(['image_path' => null]);

        return back()->with('status', 'Cover image removed.');
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        $this->deleteImage($campaign);
        $campaign->delete();

        return back()->with('status', 'Campaign deleted.');
    }

    /**
     * Store the request's uploaded image for a campaign (replacing any existing),
     * namespaced by tenant id on the shared `campaigns` disk.
     */
    private function storeImage(Request $request, Campaign $campaign): void
    {
        $this->deleteImage($campaign);

        $path = $request->file('image')?->store((string) tenant()->getTenantKey(), 'campaigns');

        if (is_string($path)) {
            $campaign->update(['image_path' => $path]);
        }
    }

    /**
     * Delete a campaign's stored cover image file, if any.
     */
    private function deleteImage(Campaign $campaign): void
    {
        if ($campaign->image_path !== null) {
            Storage::disk('campaigns')->delete($campaign->image_path);
        }
    }

    /**
     * Per-campaign analytics: fundraising KPIs + marketing traffic sources.
     */
    public function analytics(Request $request, Campaign $campaign): Response
    {
        $completed = $campaign->donations()->where('status', Donation::STATUS_COMPLETED);

        $raised = (int) (clone $completed)->sum('amount');
        $donationsCount = (clone $completed)->count();
        $donors = (int) (clone $completed)->distinct('donor_id')->count('donor_id');
        $views = $campaign->visits()->count();
        $from = Carbon::now()->subDays(29)->startOfDay();

        return Inertia::render('tenant/campaigns/analytics', [
            'campaign' => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'slug' => $campaign->slug,
                'status' => $campaign->status,
                'goal_amount' => $campaign->goal_amount,
                'currency' => $campaign->currency,
                'image_url' => $campaign->imageUrl(),
                'public_url' => '/c/'.$campaign->slug,
            ],
            'kpis' => [
                'raised' => $raised,
                'goal' => $campaign->goal_amount,
                'progress' => $campaign->goal_amount > 0
                    ? min(100, (int) round($raised / $campaign->goal_amount * 100))
                    : 0,
                'donations' => $donationsCount,
                'donors' => $donors,
                'views' => $views,
                'conversion_rate' => $views > 0
                    ? round($donationsCount / $views * 100, 1)
                    : 0.0,
                'avg_gift' => $donationsCount > 0 ? (int) round($raised / $donationsCount) : 0,
            ],
            'series' => $this->analyticsSeries($campaign, $from),
            'sources' => [
                'referrers' => $this->trafficGroup($campaign, 'referrer_host', 'Direct'),
                'utm_source' => $this->trafficGroup($campaign, 'utm_source', 'None'),
                'utm_medium' => $this->trafficGroup($campaign, 'utm_medium', 'None'),
                'utm_campaign' => $this->trafficGroup($campaign, 'utm_campaign', 'None'),
            ],
            // Which source actually drove completed gifts (revenue attribution).
            'attribution' => $this->conversionSources($campaign),
            'recentDonations' => (clone $completed)
                ->with('donor:id,name')
                ->latest('donated_at')
                ->latest('id')
                ->take(8)
                ->get()
                ->map(fn (Donation $d): array => [
                    'id' => $d->id,
                    'donor' => $d->is_anonymous ? null : $d->donor?->name,
                    'amount' => $d->amount,
                    'currency' => $d->currency,
                    'donated_at' => $d->donated_at?->toIso8601String(),
                ]),
            'can' => [
                'update' => $request->user()->can(RolesAndPermissions::CAMPAIGNS_UPDATE),
            ],
        ]);
    }

    /**
     * Daily raised + page-views series for the trend chart.
     *
     * @return list<array{date: string, label: string, raised: int, visits: int}>
     */
    private function analyticsSeries(Campaign $campaign, Carbon $from): array
    {
        /** @var array<string, array{date: string, label: string, raised: int, visits: int}> $buckets */
        $buckets = [];
        $cursor = $from->copy();
        $now = Carbon::now();

        while ($cursor->lessThanOrEqualTo($now)) {
            $buckets[$cursor->toDateString()] = [
                'date' => $cursor->toDateString(),
                'label' => $cursor->format('M j'),
                'raised' => 0,
                'visits' => 0,
            ];
            $cursor->addDay();
        }

        $campaign->donations()
            ->where('status', Donation::STATUS_COMPLETED)
            ->where('donated_at', '>=', $from)
            ->get(['amount', 'donated_at'])
            ->each(function (Donation $d) use (&$buckets): void {
                $key = $d->donated_at?->toDateString();
                if ($key !== null && isset($buckets[$key])) {
                    $buckets[$key]['raised'] += $d->amount;
                }
            });

        $campaign->visits()
            ->where('visited_at', '>=', $from)
            ->get(['visited_at'])
            ->each(function (CampaignVisit $v) use (&$buckets): void {
                $key = $v->visited_at->toDateString();
                if (isset($buckets[$key])) {
                    $buckets[$key]['visits']++;
                }
            });

        return array_values($buckets);
    }

    /**
     * Top values of a visit column, with a fallback bucket for nulls.
     *
     * @return array<int, array{label: string, count: int}>
     */
    private function trafficGroup(Campaign $campaign, string $column, string $nullLabel): array
    {
        $expression = match ($column) {
            'referrer_host' => 'COALESCE(referrer_host, ?) as label, COUNT(*) as total',
            'utm_source' => 'COALESCE(utm_source, ?) as label, COUNT(*) as total',
            'utm_medium' => 'COALESCE(utm_medium, ?) as label, COUNT(*) as total',
            'utm_campaign' => 'COALESCE(utm_campaign, ?) as label, COUNT(*) as total',
            default => 'COALESCE(referrer_host, ?) as label, COUNT(*) as total',
        };

        return $campaign->visits()
            ->selectRaw($expression, [$nullLabel])
            ->groupBy('label')
            ->orderByDesc('total')
            ->take(6)
            ->get()
            ->map(fn ($row): array => [
                'label' => (string) $row->getAttribute('label'),
                'count' => (int) $row->getAttribute('total'),
            ])
            ->all();
    }

    /**
     * Completed gifts grouped by the source that drove them — conversions and
     * revenue attributed to each first-touch UTM source.
     *
     * @return array<int, array{label: string, conversions: int, revenue: int}>
     */
    private function conversionSources(Campaign $campaign): array
    {
        return $campaign->donations()
            ->where('status', Donation::STATUS_COMPLETED)
            ->selectRaw("COALESCE(utm_source, 'Direct') as label, COUNT(*) as conversions, COALESCE(SUM(amount), 0) as revenue")
            ->groupBy('label')
            ->orderByDesc('revenue')
            ->take(6)
            ->get()
            ->map(fn ($row): array => [
                'label' => (string) $row->getAttribute('label'),
                'conversions' => (int) $row->getAttribute('conversions'),
                'revenue' => (int) $row->getAttribute('revenue'),
            ])
            ->all();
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

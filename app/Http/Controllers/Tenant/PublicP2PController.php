<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManageP2PPageRequest;
use App\Http\Requests\StoreP2PPageRequest;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\P2PPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public peer-to-peer fundraising: a supporter starts their own page for a
 * campaign and shares it. Gifts made through it are attributed to the page (and
 * still roll up to the parent campaign). No auth — pages are managed later via a
 * magic link.
 */
class PublicP2PController extends Controller
{
    /**
     * The "start your own page" form for a campaign.
     */
    public function create(Campaign $campaign): Response
    {
        $this->abortUnlessAcceptingPages($campaign);

        return Inertia::render('public/p2p-start', [
            'tenant' => $this->tenantPayload(),
            'campaign' => [
                'title' => $campaign->title,
                'slug' => $campaign->slug,
                'image_url' => $campaign->imageUrl(),
            ],
        ]);
    }

    public function store(StoreP2PPageRequest $request, Campaign $campaign): RedirectResponse
    {
        $this->abortUnlessAcceptingPages($campaign);

        $data = $request->validated();

        $page = P2PPage::create([
            'campaign_id' => $campaign->id,
            'slug' => $this->uniqueSlug($data['fundraiser_name'].'-'.$data['title']),
            'fundraiser_name' => $data['fundraiser_name'],
            'fundraiser_email' => $data['fundraiser_email'],
            'title' => $data['title'],
            'story' => $data['story'] ?? null,
            'goal_amount' => (int) round(((float) $data['goal_amount']) * 100),
            'manage_token' => P2PPage::newManageToken(),
            'status' => P2PPage::STATUS_ACTIVE,
        ]);

        // Land the fundraiser on their private dashboard (magic-link) so they can
        // share + manage; the public page lives at /p/{slug}.
        return redirect()
            ->route('public.p2p.manage', $page->manage_token)
            ->with('status', 'Your fundraising page is live — share your link!');
    }

    /**
     * The public peer-to-peer page. Donating links to the campaign's donate flow
     * with `?p2p={slug}`, which attributes the gift back to this page.
     */
    public function show(P2PPage $p2pPage): Response
    {
        $p2pPage->loadMissing('campaign');
        $campaign = $p2pPage->campaign;
        $raised = $p2pPage->raisedAmount();

        return Inertia::render('public/p2p', [
            'tenant' => $this->tenantPayload(),
            'page' => [
                'title' => $p2pPage->title,
                'fundraiser_name' => $p2pPage->fundraiser_name,
                'story' => $p2pPage->story,
                'goal_amount' => $p2pPage->goal_amount,
                'raised' => $raised,
                'image_url' => $p2pPage->imageUrl() ?? $campaign->imageUrl(),
                'donations_count' => (int) $p2pPage->donations()
                    ->where('status', Donation::STATUS_COMPLETED)->count(),
                'currency' => $campaign->currency,
            ],
            'campaign' => [
                'title' => $campaign->title,
                'slug' => $campaign->slug,
            ],
            'donateUrl' => '/c/'.$campaign->slug.'?p2p='.$p2pPage->slug,
            'campaignsUrl' => url('/c'),
        ]);
    }

    /**
     * The fundraiser's private, password-less dashboard (reached via the manage
     * token). Edit the page, see their donors, grab share links.
     */
    public function manage(string $token): Response
    {
        $page = $this->resolve($token);
        $page->loadMissing('campaign');
        $campaign = $page->campaign;

        $donors = $page->donations()
            ->where('status', Donation::STATUS_COMPLETED)
            ->with('donor:id,name')
            ->latest('donated_at')
            ->latest('id')
            ->take(50)
            ->get()
            ->map(fn (Donation $donation): array => [
                'name' => $donation->is_anonymous ? null : $donation->donor?->name,
                'amount' => $donation->amount,
                'currency' => $donation->currency,
                'donated_at' => $donation->donated_at?->toDateString(),
            ])
            ->all();

        return Inertia::render('public/p2p-manage', [
            'tenant' => $this->tenantPayload(),
            'token' => $token,
            'page' => [
                'title' => $page->title,
                'fundraiser_name' => $page->fundraiser_name,
                'story' => $page->story,
                'goal_amount' => $page->goal_amount,
                'raised' => $page->raisedAmount(),
                'status' => $page->status,
                'currency' => $campaign->currency,
                'public_url' => tenant()->url('/p/'.$page->slug),
                'donations_count' => count($donors),
            ],
            'campaign' => ['title' => $campaign->title, 'slug' => $campaign->slug],
            'donors' => $donors,
        ]);
    }

    public function update(ManageP2PPageRequest $request, string $token): RedirectResponse
    {
        $page = $this->resolve($token);
        $data = $request->validated();

        $page->update([
            'title' => $data['title'],
            'story' => $data['story'] ?? null,
            'goal_amount' => (int) round(((float) $data['goal_amount']) * 100),
            'status' => $data['status'],
        ]);

        return back()->with('status', 'Your page has been updated.');
    }

    private function resolve(string $token): P2PPage
    {
        return P2PPage::query()->where('manage_token', $token)->firstOrFail();
    }

    private function abortUnlessAcceptingPages(Campaign $campaign): void
    {
        abort_unless(
            in_array($campaign->status, [Campaign::STATUS_ACTIVE, Campaign::STATUS_COMPLETED], true),
            404,
        );
    }

    /**
     * @return array{name: string, branding: array<string, mixed>}
     */
    private function tenantPayload(): array
    {
        return [
            'name' => tenant()->name,
            'branding' => tenant()->branding(),
        ];
    }

    /**
     * A page slug unique within the tenant, from a base string.
     */
    private function uniqueSlug(string $base): string
    {
        $slug = Str::slug(Str::limit($base, 60, ''));
        $slug = $slug !== '' ? $slug : 'fundraiser';
        $candidate = $slug;
        $n = 2;

        while (P2PPage::where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$n++;
        }

        return $candidate;
    }
}

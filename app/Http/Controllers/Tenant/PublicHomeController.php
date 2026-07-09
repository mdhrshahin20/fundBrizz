<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\HomeController;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Support\TenantSite;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The tenant's public-facing home page (the organization's own landing page,
 * served at the root of its subdomain / custom domain for anonymous visitors).
 * Authenticated staff are sent to the dashboard by {@see HomeController}.
 */
class PublicHomeController extends Controller
{
    public function index(): Response
    {
        $campaigns = Campaign::query()
            ->where('status', Campaign::STATUS_ACTIVE)
            ->withSum(['donations as raised' => fn ($q) => $q->where('status', Donation::STATUS_COMPLETED)], 'amount')
            ->withCount(['donations as donations_count' => fn ($q) => $q->where('status', Donation::STATUS_COMPLETED)])
            ->latest()
            ->take(6)
            ->get()
            ->map(fn (Campaign $campaign): array => [
                'title' => $campaign->title,
                'slug' => $campaign->slug,
                'summary' => $campaign->summary,
                'goal_amount' => $campaign->goal_amount,
                'currency' => $campaign->currency,
                'image_url' => $campaign->imageUrl(),
                'raised' => (int) ($campaign->getAttribute('raised') ?? 0),
                'donations_count' => (int) $campaign->getAttribute('donations_count'),
            ])
            ->all();

        $tenant = tenant();
        $homeUrl = url('/');

        $content = TenantSite::content($tenant);

        // Surface the tenant's chosen featured campaign first (the page treats
        // campaigns[0] as the hero card).
        if ($content['featured_slug'] !== null) {
            usort($campaigns, fn (array $a, array $b): int => ($a['slug'] === $content['featured_slug'] ? 0 : 1)
                <=> ($b['slug'] === $content['featured_slug'] ? 0 : 1));
        }

        $faqs = TenantSite::faqs($tenant);
        $seo = TenantSite::seo(
            $tenant,
            $tenant->name.' — Support our cause',
            is_string($tenant->tagline) && $tenant->tagline !== ''
                ? $tenant->tagline
                : 'Support '.$tenant->name.' — browse our fundraising campaigns and make a difference today.',
            $homeUrl,
        );

        return Inertia::render('public/home', [
            'tenant' => [
                'name' => $tenant->name,
                'branding' => $tenant->branding(),
            ],
            'content' => $content,
            'faqs' => $faqs,
            'stats' => [
                'raised' => (int) Donation::query()->where('status', Donation::STATUS_COMPLETED)->sum('amount'),
                'campaigns' => Campaign::query()->where('status', Campaign::STATUS_ACTIVE)->count(),
                'supporters' => Donor::query()->count(),
                'currency' => is_string($tenant->currency) ? $tenant->currency : 'USD',
            ],
            'campaigns' => $campaigns,
            'campaignsUrl' => url('/c'),
            'seo' => $seo,
            'structuredData' => TenantSite::structuredData($tenant, $seo, $faqs, $homeUrl),
        ]);
    }
}

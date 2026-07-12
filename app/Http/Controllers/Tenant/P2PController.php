<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\P2PPage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tenant-admin overview of peer-to-peer fundraising pages across the workspace —
 * who's raising money, how much, and for which campaign.
 */
class P2PController extends Controller
{
    public function index(): Response
    {
        $pages = P2PPage::query()
            ->with('campaign:id,title,slug')
            ->withSum(
                ['donations as raised' => fn ($query) => $query->where('status', Donation::STATUS_COMPLETED)],
                'amount',
            )
            ->withCount(
                ['donations as supporters' => fn ($query) => $query->where('status', Donation::STATUS_COMPLETED)],
            )
            ->latest()
            ->get()
            ->map(fn (P2PPage $page): array => [
                'id' => $page->id,
                'title' => $page->title,
                'fundraiser_name' => $page->fundraiser_name,
                'campaign' => $page->campaign->title,
                'slug' => $page->slug,
                'raised' => (int) ($page->getAttribute('raised') ?? 0),
                'supporters' => (int) $page->getAttribute('supporters'),
                'status' => $page->status,
                'created_at' => $page->created_at?->toDateString(),
            ])
            ->all();

        $totalRaised = 0;
        $active = 0;

        foreach ($pages as $page) {
            $totalRaised += $page['raised'];

            if ($page['status'] === P2PPage::STATUS_ACTIVE) {
                $active++;
            }
        }

        return Inertia::render('tenant/p2p', [
            'pages' => $pages,
            'stats' => [
                'pages' => count($pages),
                'raised' => $totalRaised,
                'active' => $active,
                'currency' => is_string(tenant()->currency) ? tenant()->currency : 'USD',
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The embed-code builder. Lists the tenant's shareable campaigns and hands the
 * frontend everything it needs to render live previews and copyable snippets
 * (see {@see EmbedController} for what the snippets load).
 */
class WidgetController extends Controller
{
    public function index(): Response
    {
        $campaigns = Campaign::query()
            ->whereIn('status', [Campaign::STATUS_ACTIVE, Campaign::STATUS_COMPLETED])
            ->latest()
            ->get(['id', 'title', 'slug', 'status'])
            ->map(fn (Campaign $campaign): array => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'slug' => $campaign->slug,
                'status' => $campaign->status,
            ])
            ->all();

        return Inertia::render('tenant/widgets', [
            'campaigns' => $campaigns,
            'baseUrl' => rtrim((string) tenant()->url('/'), '/'),
            'brandColor' => tenant()->primaryColor(),
        ]);
    }
}

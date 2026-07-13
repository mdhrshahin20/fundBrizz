<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Support\Ai\AiClient;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The AI grant-proposal drafter: a brief-in, structured-proposal-out workspace.
 * Generation itself is handled by {@see AiController::grantProposal()}.
 */
class GrantController extends Controller
{
    public function index(AiClient $ai): Response
    {
        return Inertia::render('tenant/grants/index', [
            'aiAvailable' => $ai->available(),
            'campaigns' => Campaign::query()
                ->orderByDesc('created_at')
                ->get(['id', 'title'])
                ->map(fn (Campaign $c): array => ['id' => $c->id, 'title' => $c->title])
                ->all(),
        ]);
    }
}

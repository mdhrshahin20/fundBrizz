<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Support\Ai\AiClient;
use App\Support\Analytics\DonorInsights;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Donor lapse-risk & upgrade-potential insights. The lists are deterministic
 * heuristics ({@see DonorInsights}); the optional AI strategy narrative is
 * generated separately by {@see AiController::donorStrategy()} from aggregates.
 */
class DonorInsightsController extends Controller
{
    public function index(DonorInsights $insights, AiClient $ai): Response
    {
        return Inertia::render('tenant/donor-insights', [
            'insights' => $insights->build(),
            'aiAvailable' => $ai->available(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Support\Analytics\InsightsReport;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public, read-only shared analytics dashboard, reached by the per-tenant
 * share token. No auth — the unguessable token is the credential.
 */
class PublicInsightsController extends Controller
{
    public function show(string $token, InsightsReport $report): Response
    {
        $stored = tenant()->getAttribute('insights_share_token');

        abort_unless(
            is_string($stored) && $stored !== '' && hash_equals($stored, $token),
            404,
        );

        return Inertia::render('public/insights', [
            'tenant' => [
                'name' => tenant()->name,
                'branding' => tenant()->branding(),
            ],
            'report' => $report->build(90),
        ]);
    }
}

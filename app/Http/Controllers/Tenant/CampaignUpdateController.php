<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCampaignUpdateRequest;
use App\Models\Campaign;
use App\Models\CampaignUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Progress updates posted to a campaign (shown on the hosted page timeline).
 * Gated by the campaign update permission via the route middleware.
 */
class CampaignUpdateController extends Controller
{
    public function store(StoreCampaignUpdateRequest $request, Campaign $campaign): RedirectResponse
    {
        $campaign->updates()->create(
            $request->validated() + ['created_by' => $request->user()->id],
        );

        return back()->with('status', 'Update posted.');
    }

    public function destroy(Request $request, Campaign $campaign, CampaignUpdate $update): RedirectResponse
    {
        abort_unless($update->campaign_id === $campaign->id, 404);

        $update->delete();

        return back()->with('status', 'Update deleted.');
    }
}

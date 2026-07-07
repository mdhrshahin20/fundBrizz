<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Records that the current member has finished (or skipped) the guided dashboard
 * tour, so the coach marks don't reappear on their next visit.
 */
class TourController extends Controller
{
    public function complete(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['tour_completed_at' => now()])->save();

        return back();
    }
}

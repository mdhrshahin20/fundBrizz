<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDonorSegmentRequest;
use App\Models\DonorSegment;
use Illuminate\Http\RedirectResponse;

/**
 * Saved donor segments (named tag / lifetime-value filters).
 */
class DonorSegmentController extends Controller
{
    public function store(StoreDonorSegmentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $segment = DonorSegment::create([
            'name' => $data['name'],
            'tag' => ($data['tag'] ?? '') !== '' ? $data['tag'] : null,
            'min_value' => isset($data['min_value'])
                ? (int) round(((float) $data['min_value']) * 100)
                : null,
        ]);

        return redirect()->route('tenant.donors.index', ['segment' => $segment->id])
            ->with('status', "Segment \"{$segment->name}\" saved.");
    }

    public function destroy(DonorSegment $segment): RedirectResponse
    {
        $segment->delete();

        return redirect()->route('tenant.donors.index')
            ->with('status', 'Segment removed.');
    }
}

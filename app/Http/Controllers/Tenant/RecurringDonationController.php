<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManageRecurringRequest;
use App\Models\RecurringDonation;
use App\Support\RolesAndPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The org-facing recurring donations dashboard: MRR, plan counts, the failed
 * (dunning) queue, and per-plan controls (pause / resume / cancel / change amount).
 */
class RecurringDonationController extends Controller
{
    public function index(Request $request): Response
    {
        $active = RecurringDonation::query()->active()->get();

        $plans = RecurringDonation::query()
            ->with(['donor:id,name', 'campaign:id,title'])
            ->orderByRaw("status = 'active' desc")
            ->latest()
            ->get()
            ->map(fn (RecurringDonation $r): array => [
                'id' => $r->id,
                'donor' => $r->donor?->name,
                'campaign' => $r->campaign?->title,
                'amount' => $r->amount,
                'currency' => $r->currency,
                'frequency' => $r->frequency,
                'status' => $r->status,
                'next_charge_at' => $r->next_charge_at?->toDateString(),
                'failed_attempts' => $r->failed_attempts,
            ]);

        return Inertia::render('tenant/recurring', [
            'stats' => [
                'mrr' => $active->sum(fn (RecurringDonation $r): int => $r->monthlyAmount()),
                'active' => $active->count(),
                'paused' => RecurringDonation::query()->where('status', RecurringDonation::STATUS_PAUSED)->count(),
                'cancelled' => RecurringDonation::query()->where('status', RecurringDonation::STATUS_CANCELLED)->count(),
                'failing' => RecurringDonation::query()->active()->where('failed_attempts', '>', 0)->count(),
            ],
            'plans' => $plans,
            'canManage' => $request->user()->can(RolesAndPermissions::DONATIONS_CREATE),
        ]);
    }

    public function update(ManageRecurringRequest $request, RecurringDonation $recurring): RedirectResponse
    {
        $data = $request->validated();

        $recurring->applyAction(
            $data['action'],
            isset($data['amount']) ? (float) $data['amount'] : null,
        );

        return back()->with('status', 'Recurring donation updated.');
    }
}

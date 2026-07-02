<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDonorRequest;
use App\Http\Requests\UpdateDonorRequest;
use App\Models\Donation;
use App\Models\Donor;
use App\Support\RolesAndPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Donor CRM for the current tenant. Runs against the tenant database; access is
 * gated by the spatie permissions on the `can:` route middleware. Lifetime value
 * is derived from each donor's completed donations (stored in minor units).
 */
class DonorController extends Controller
{
    public function index(Request $request): Response
    {
        $donors = Donor::query()
            ->withSum(['donations as lifetime_value' => $this->completedDonations()], 'amount')
            ->withCount(['donations as donations_count' => $this->completedDonations()])
            ->withMax(['donations as last_donated_at' => $this->completedDonations()], 'donated_at')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Donor $donor): array => [
                'id' => $donor->id,
                'name' => $donor->name,
                'email' => $donor->email,
                'phone' => $donor->phone,
                'lifetime_value' => (int) ($donor->getAttribute('lifetime_value') ?? 0),
                'donations_count' => (int) $donor->getAttribute('donations_count'),
                'last_donated_at' => $donor->getAttribute('last_donated_at'),
            ]);

        return Inertia::render('tenant/donors/index', [
            'donors' => $donors,
            'can' => [
                'create' => $request->user()->can(RolesAndPermissions::DONORS_CREATE),
                'update' => $request->user()->can(RolesAndPermissions::DONORS_UPDATE),
                'delete' => $request->user()->can(RolesAndPermissions::DONORS_DELETE),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('tenant/donors/form', [
            'donor' => null,
        ]);
    }

    public function store(StoreDonorRequest $request): RedirectResponse
    {
        $donor = Donor::create($request->validated());

        return redirect()->route('tenant.donors.show', $donor)
            ->with('status', "Donor \"{$donor->name}\" added.");
    }

    public function show(Request $request, Donor $donor): Response
    {
        $donations = $donor->donations()
            ->with('campaign:id,title')
            ->latest('donated_at')
            ->latest('id')
            ->get()
            ->map(fn (Donation $donation): array => [
                'id' => $donation->id,
                'amount' => $donation->amount,
                'currency' => $donation->currency,
                'status' => $donation->status,
                'frequency' => $donation->frequency,
                'campaign' => $donation->campaign?->title,
                'donated_at' => $donation->donated_at?->toDateString(),
            ]);

        return Inertia::render('tenant/donors/show', [
            'donor' => [
                'id' => $donor->id,
                'name' => $donor->name,
                'email' => $donor->email,
                'phone' => $donor->phone,
                'notes' => $donor->notes,
                'lifetime_value' => $donor->lifetimeValue(),
                'donations_count' => $donations->count(),
            ],
            'donations' => $donations,
            'can' => [
                'update' => $request->user()->can(RolesAndPermissions::DONORS_UPDATE),
                'delete' => $request->user()->can(RolesAndPermissions::DONORS_DELETE),
            ],
        ]);
    }

    public function edit(Donor $donor): Response
    {
        return Inertia::render('tenant/donors/form', [
            'donor' => [
                'id' => $donor->id,
                'name' => $donor->name,
                'email' => $donor->email,
                'phone' => $donor->phone,
                'notes' => $donor->notes,
            ],
        ]);
    }

    public function update(UpdateDonorRequest $request, Donor $donor): RedirectResponse
    {
        $donor->update($request->validated());

        return redirect()->route('tenant.donors.show', $donor)
            ->with('status', "Donor \"{$donor->name}\" updated.");
    }

    public function destroy(Donor $donor): RedirectResponse
    {
        $donor->delete();

        return redirect()->route('tenant.donors.index')
            ->with('status', 'Donor deleted.');
    }

    /**
     * Scope callback that limits a donations relation to completed gifts.
     *
     * @return \Closure(Builder<Donation>): void
     */
    private function completedDonations(): \Closure
    {
        return function (Builder $query): void {
            $query->where('status', Donation::STATUS_COMPLETED);
        };
    }
}

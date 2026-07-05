<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDonorRequest;
use App\Http\Requests\UpdateDonorRequest;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\DonorSegment;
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
        $activeTag = $request->string('tag')->toString() ?: null;

        // A saved segment applies its own tag + minimum-lifetime-value filter.
        $segment = $request->filled('segment')
            ? DonorSegment::find($request->integer('segment'))
            : null;
        if ($segment !== null) {
            $activeTag = $segment->tag;
        }
        $minValue = $segment?->min_value;

        $donors = Donor::query()
            ->when($activeTag !== null, fn ($q) => $q->whereJsonContains('tags', $activeTag))
            ->withSum(['donations as lifetime_value' => $this->completedDonations()], 'amount')
            ->withCount(['donations as donations_count' => $this->completedDonations()])
            ->withMax(['donations as last_donated_at' => $this->completedDonations()], 'donated_at')
            ->withExists(['donations as is_recurring' => $this->recurringDonations()])
            ->when($minValue !== null, fn ($q) => $q->whereIn('donors.id', function ($sub) use ($minValue) {
                $sub->select('donor_id')
                    ->from('donations')
                    ->where('status', Donation::STATUS_COMPLETED)
                    ->groupBy('donor_id')
                    ->havingRaw('SUM(amount) >= ?', [$minValue]);
            }))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Donor $donor): array {
                $ltv = (int) ($donor->getAttribute('lifetime_value') ?? 0);

                return [
                    'id' => $donor->id,
                    'name' => $donor->name,
                    'email' => $donor->email,
                    'phone' => $donor->phone,
                    'tags' => $donor->tags ?? [],
                    'lifetime_value' => $ltv,
                    'donations_count' => (int) $donor->getAttribute('donations_count'),
                    'last_donated_at' => $donor->getAttribute('last_donated_at'),
                    'is_major' => $ltv >= Donor::MAJOR_DONOR_CENTS,
                    'is_recurring' => (bool) $donor->getAttribute('is_recurring'),
                ];
            });

        return Inertia::render('tenant/donors/index', [
            'donors' => $donors,
            'allTags' => $this->allTags(),
            'activeTag' => $activeTag,
            'segments' => DonorSegment::orderBy('name')->get()->map(fn (DonorSegment $s): array => [
                'id' => $s->id,
                'name' => $s->name,
                'tag' => $s->tag,
                'min_value' => $s->min_value,
            ]),
            'activeSegment' => $segment?->id,
            'can' => [
                'create' => $request->user()->can(RolesAndPermissions::DONORS_CREATE),
                'update' => $request->user()->can(RolesAndPermissions::DONORS_UPDATE),
                'delete' => $request->user()->can(RolesAndPermissions::DONORS_DELETE),
            ],
        ]);
    }

    /**
     * Every distinct tag in use across the tenant's donors, sorted.
     *
     * @return array<int, string>
     */
    private function allTags(): array
    {
        return Donor::query()
            ->whereNotNull('tags')
            ->pluck('tags')
            ->flatMap(fn ($tags) => is_array($tags) ? $tags : [])
            ->unique()
            ->sort()
            ->values()
            ->all();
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
                'tags' => $donor->tags ?? [],
                'lifetime_value' => $donor->lifetimeValue(),
                'donations_count' => $donations->count(),
                'is_major' => $donor->lifetimeValue() >= Donor::MAJOR_DONOR_CENTS,
                'is_recurring' => $donor->donations()
                    ->where('status', Donation::STATUS_COMPLETED)
                    ->where('frequency', '!=', Donation::FREQUENCY_ONE_TIME)
                    ->exists(),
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
                'tags' => $donor->tags ?? [],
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

    /**
     * Scope callback for completed, recurring (non-one-time) donations.
     *
     * @return \Closure(Builder<Donation>): void
     */
    private function recurringDonations(): \Closure
    {
        return function (Builder $query): void {
            $query->where('status', Donation::STATUS_COMPLETED)
                ->where('frequency', '!=', Donation::FREQUENCY_ONE_TIME);
        };
    }
}

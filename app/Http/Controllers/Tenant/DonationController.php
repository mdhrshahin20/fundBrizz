<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\SendDonationNotifications;
use App\Actions\SendDonationReceipt;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDonationRequest;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Support\RolesAndPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Records and lists donations for the current tenant. Primarily used to log
 * manual / offline gifts (cheque, cash, bank transfer); online gifts arrive via
 * the public campaign page. Amounts are stored in minor units (cents).
 */
class DonationController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        $donations = $this->filtered($filters)
            ->with(['campaign:id,title', 'donor:id,name'])
            ->orderBy(...$this->sortColumn($filters['sort']))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Donation $donation): array => [
                'id' => $donation->id,
                'amount' => $donation->amount,
                'currency' => $donation->currency,
                'status' => $donation->status,
                'frequency' => $donation->frequency,
                'payment_method' => $donation->payment_method,
                'campaign' => $donation->campaign?->title,
                'donor' => $donation->is_anonymous ? null : $donation->donor?->name,
                'donated_at' => $donation->donated_at?->toDateString(),
            ]);

        // Stats reflect the completed gifts within the current filter.
        $completed = $this->filtered($filters)->where('status', Donation::STATUS_COMPLETED);
        $raised = (int) (clone $completed)->sum('amount');
        $count = (clone $completed)->count();

        return Inertia::render('tenant/donations/index', [
            'donations' => $donations,
            'filters' => $filters,
            'totals' => [
                'raised' => $raised,
                'count' => $count,
                'average' => $count > 0 ? (int) round($raised / $count) : 0,
            ],
            'campaignOptions' => Campaign::query()
                ->orderBy('title')
                ->get(['id', 'title'])
                ->map(fn (Campaign $campaign): array => [
                    'value' => (string) $campaign->id,
                    'label' => $campaign->title,
                ]),
            'methodOptions' => Donation::query()
                ->whereNotNull('payment_method')
                ->distinct()
                ->orderBy('payment_method')
                ->pluck('payment_method')
                ->map(fn (string $method): array => ['value' => $method, 'label' => $method])
                ->values(),
            'can' => [
                'create' => $request->user()->can(RolesAndPermissions::DONATIONS_CREATE),
                'delete' => $request->user()->can(RolesAndPermissions::DONATIONS_DELETE),
            ],
        ]);
    }

    /**
     * Normalise the request into the supported filter set.
     *
     * @return array{search: string, status: string, frequency: string, method: string, campaign: string, from: string, to: string, min: string, max: string, sort: string}
     */
    private function filters(Request $request): array
    {
        return [
            'search' => trim($request->string('search')->toString()),
            'status' => $request->string('status')->toString(),
            'frequency' => $request->string('frequency')->toString(),
            'method' => $request->string('method')->toString(),
            'campaign' => $request->string('campaign')->toString(),
            'from' => $request->string('from')->toString(),
            'to' => $request->string('to')->toString(),
            'min' => $request->string('min')->toString(),
            'max' => $request->string('max')->toString(),
            'sort' => $request->string('sort')->toString() ?: 'recent',
        ];
    }

    /**
     * Build the filtered donations query shared by the list and its stats.
     *
     * @param  array<string, string>  $filters
     * @return Builder<Donation>
     */
    private function filtered(array $filters): Builder
    {
        return Donation::query()
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $term = '%'.$filters['search'].'%';
                $query->where(function ($inner) use ($term) {
                    $inner->whereHas('donor', fn ($d) => $d->where('name', 'like', $term)->orWhere('email', 'like', $term))
                        ->orWhereHas('campaign', fn ($c) => $c->where('title', 'like', $term))
                        ->orWhere('message', 'like', $term);
                });
            })
            ->when(in_array($filters['status'], Donation::STATUSES, true), fn ($q) => $q->where('status', $filters['status']))
            ->when(in_array($filters['frequency'], Donation::FREQUENCIES, true), fn ($q) => $q->where('frequency', $filters['frequency']))
            ->when($filters['method'] !== '', fn ($q) => $q->where('payment_method', $filters['method']))
            ->when(ctype_digit($filters['campaign']), fn ($q) => $q->where('campaign_id', (int) $filters['campaign']))
            ->when($filters['from'] !== '', fn ($q) => $q->whereDate('donated_at', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn ($q) => $q->whereDate('donated_at', '<=', $filters['to']))
            ->when(is_numeric($filters['min']), fn ($q) => $q->where('amount', '>=', (int) round(((float) $filters['min']) * 100)))
            ->when(is_numeric($filters['max']), fn ($q) => $q->where('amount', '<=', (int) round(((float) $filters['max']) * 100)));
    }

    /**
     * Map a sort key to an [column, direction] pair.
     *
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    private function sortColumn(string $sort): array
    {
        return match ($sort) {
            'oldest' => ['donated_at', 'asc'],
            'amount_high' => ['amount', 'desc'],
            'amount_low' => ['amount', 'asc'],
            default => ['donated_at', 'desc'],
        };
    }

    public function create(): Response
    {
        return Inertia::render('tenant/donations/form', [
            'campaigns' => Campaign::query()->orderBy('title')->get(['id', 'title', 'currency']),
            'donors' => Donor::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreDonationRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // A gift with no attributed donor is anonymous by definition.
        $isAnonymous = empty($data['donor_id']) || ($data['is_anonymous'] ?? false);

        Donation::create([
            'campaign_id' => $data['campaign_id'],
            'donor_id' => $data['donor_id'] ?? null,
            'amount' => (int) round(((float) $data['amount']) * 100),
            'currency' => strtoupper($data['currency']),
            'frequency' => $data['frequency'],
            'status' => $data['status'],
            'is_anonymous' => $isAnonymous,
            'payment_method' => $data['payment_method'] ?? 'offline',
            'message' => $data['message'] ?? null,
            'donated_at' => $data['donated_at'] ?? now(),
        ]);

        return redirect()->route('tenant.donations.index')
            ->with('status', 'Donation recorded.');
    }

    /**
     * Confirm a pending gift (e.g. an offline bank-transfer pledge) as received:
     * mark it completed and issue the tax receipt.
     */
    public function confirm(Donation $donation, SendDonationReceipt $receipts, SendDonationNotifications $notifications): RedirectResponse
    {
        abort_unless($donation->status === Donation::STATUS_PENDING, 404);

        $donation->update([
            'status' => Donation::STATUS_COMPLETED,
            'donated_at' => $donation->donated_at ?? now(),
        ]);

        $receipts->handle($donation);
        $notifications->handle($donation);

        return back()->with('status', 'Donation marked as paid.');
    }

    public function destroy(Donation $donation): RedirectResponse
    {
        $donation->delete();

        return back()->with('status', 'Donation deleted.');
    }
}

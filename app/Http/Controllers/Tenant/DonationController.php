<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\SendDonationReceipt;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDonationRequest;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Support\RolesAndPermissions;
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
        $donations = Donation::query()
            ->with(['campaign:id,title', 'donor:id,name'])
            ->latest('donated_at')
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

        return Inertia::render('tenant/donations/index', [
            'donations' => $donations,
            'totals' => [
                'raised' => (int) Donation::query()->where('status', Donation::STATUS_COMPLETED)->sum('amount'),
                'count' => Donation::query()->where('status', Donation::STATUS_COMPLETED)->count(),
            ],
            'can' => [
                'create' => $request->user()->can(RolesAndPermissions::DONATIONS_CREATE),
                'delete' => $request->user()->can(RolesAndPermissions::DONATIONS_DELETE),
            ],
        ]);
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
    public function confirm(Donation $donation, SendDonationReceipt $receipts): RedirectResponse
    {
        abort_unless($donation->status === Donation::STATUS_PENDING, 404);

        $donation->update([
            'status' => Donation::STATUS_COMPLETED,
            'donated_at' => $donation->donated_at ?? now(),
        ]);

        $receipts->handle($donation);

        return back()->with('status', 'Donation marked as paid.');
    }

    public function destroy(Donation $donation): RedirectResponse
    {
        $donation->delete();

        return back()->with('status', 'Donation deleted.');
    }
}

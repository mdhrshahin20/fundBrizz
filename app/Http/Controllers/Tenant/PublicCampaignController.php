<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicDonationRequest;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Support\Payments\DonationCheckout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * The public, unauthenticated fundraising page for a single campaign, served on
 * the tenant's subdomain (e.g. acme.localhost/c/clean-water). Anyone can view an
 * active or completed campaign and — while it is active — make a donation.
 *
 * Payments go through Stripe Checkout when configured (see {@see DonationCheckout});
 * with no Stripe keys the app runs in "demo mode" and records the gift instantly.
 */
class PublicCampaignController extends Controller
{
    public function show(Request $request, Campaign $campaign, DonationCheckout $checkout): Response|RedirectResponse
    {
        abort_unless(
            in_array($campaign->status, [Campaign::STATUS_ACTIVE, Campaign::STATUS_COMPLETED], true),
            404,
        );

        // Handle the return trip from Stripe Checkout, then redirect to a clean
        // URL so a refresh can't re-trigger reconciliation.
        $checkoutParam = $request->query('checkout');

        if (is_string($checkoutParam) && $checkoutParam === 'cancelled') {
            return redirect()->to('/c/'.$campaign->slug)->with('donation_cancelled', true);
        }

        if (is_string($checkoutParam) && $checkoutParam !== '') {
            $this->finalizeReturnedCheckout($request, $campaign, $checkout, $checkoutParam);

            return redirect()->to('/c/'.$campaign->slug);
        }

        return Inertia::render('public/campaign', [
            'tenant' => ['name' => tenant()->name],
            'campaign' => [
                'title' => $campaign->title,
                'slug' => $campaign->slug,
                'summary' => $campaign->summary,
                'story' => $campaign->story,
                'goal_amount' => $campaign->goal_amount,
                'currency' => $campaign->currency,
                'status' => $campaign->status,
                'deadline' => $campaign->deadline?->toDateString(),
            ],
            'raised' => $campaign->raisedAmount(),
            'donationsCount' => $campaign->donations()->where('status', Donation::STATUS_COMPLETED)->count(),
            'acceptsDonations' => $campaign->status === Campaign::STATUS_ACTIVE,
            'paymentMode' => $checkout->enabled() ? 'stripe' : 'demo',
            // Populated only on the redirect right after a successful gift.
            'justDonated' => $request->session()->get('just_donated'),
            'cancelled' => (bool) $request->session()->get('donation_cancelled'),
        ]);
    }

    public function donate(PublicDonationRequest $request, Campaign $campaign, DonationCheckout $checkout): HttpResponse
    {
        abort_unless($campaign->status === Campaign::STATUS_ACTIVE, 404);

        $data = $request->validated();
        $isAnonymous = $data['is_anonymous'] ?? false;

        // Attribute the gift to a donor (de-duplicated by email) unless anonymous.
        $donor = null;
        if (! $isAnonymous && ! empty($data['email'])) {
            $donor = Donor::firstOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name']],
            );
        }

        $amount = (int) round(((float) $data['amount']) * 100);
        $usingGateway = $checkout->enabled();

        $donation = Donation::create([
            'campaign_id' => $campaign->id,
            'donor_id' => $donor?->id,
            'amount' => $amount,
            'currency' => $campaign->currency,
            'frequency' => $data['frequency'],
            // Pending until Stripe confirms; instantly completed in demo mode.
            'status' => $usingGateway ? Donation::STATUS_PENDING : Donation::STATUS_COMPLETED,
            'is_anonymous' => $isAnonymous || $donor === null,
            'payment_method' => $usingGateway ? 'stripe' : 'online',
            'message' => $data['message'] ?? null,
            'donated_at' => now(),
        ]);

        if (! $usingGateway) {
            return redirect()
                ->route('public.campaign.show', $campaign)
                ->with('just_donated', ['amount' => $amount, 'currency' => $campaign->currency]);
        }

        // Leave for Stripe's hosted checkout; Inertia turns this into a full-page
        // client-side redirect (X-Inertia-Location).
        return Inertia::location($checkout->start($donation, $campaign));
    }

    /**
     * Verify a returned Checkout session and complete the matching pending
     * donation, flashing a thank-you for the redirected page to render.
     */
    private function finalizeReturnedCheckout(
        Request $request,
        Campaign $campaign,
        DonationCheckout $checkout,
        string $sessionId,
    ): void {
        $donation = Donation::query()
            ->where('campaign_id', $campaign->id)
            ->where('transaction_reference', $sessionId)
            ->where('status', Donation::STATUS_PENDING)
            ->first();

        if ($donation === null || ! $checkout->sessionIsPaid($sessionId)) {
            return;
        }

        $donation->update(['status' => Donation::STATUS_COMPLETED]);

        $request->session()->flash('just_donated', [
            'amount' => $donation->amount,
            'currency' => $donation->currency,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\SendDonationReceipt;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicDonationRequest;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\PaymentGateway;
use App\Models\RecurringDonation;
use App\Support\Payments\DonationCheckout;
use App\Support\Payments\PayPalCheckout;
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
    public function show(Request $request, Campaign $campaign, DonationCheckout $checkout, PayPalCheckout $paypal): Response|RedirectResponse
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

        // Handle the return trip from PayPal (approve → return_url?token=ORDER_ID).
        $paypalParam = $request->query('paypal');

        if (is_string($paypalParam) && $paypalParam === 'cancelled') {
            return redirect()->to('/c/'.$campaign->slug)->with('donation_cancelled', true);
        }

        $paypalOrder = $request->query('token');

        if (is_string($paypalOrder) && $paypalOrder !== '') {
            $this->finalizeReturnedPayPal($request, $campaign, $paypal, $paypalOrder);

            return redirect()->to('/c/'.$campaign->slug);
        }

        return Inertia::render('public/campaign', [
            'tenant' => [
                'name' => tenant()->name,
                'branding' => tenant()->branding(),
            ],
            'campaign' => [
                'title' => $campaign->title,
                'slug' => $campaign->slug,
                'summary' => $campaign->summary,
                'story' => $campaign->story,
                'goal_amount' => $campaign->goal_amount,
                'currency' => $campaign->currency,
                'status' => $campaign->status,
                'template' => $campaign->template,
                'image_url' => $campaign->imageUrl(),
                'deadline' => $campaign->deadline?->toDateString(),
                'faq' => $campaign->faq ?? [],
            ],
            'raised' => $campaign->raisedAmount(),
            'donationsCount' => $campaign->donations()->where('status', Donation::STATUS_COMPLETED)->count(),
            'recentDonors' => $campaign->donations()
                ->where('status', Donation::STATUS_COMPLETED)
                ->with('donor:id,name')
                ->latest('donated_at')
                ->latest('id')
                ->take(8)
                ->get()
                ->map(fn (Donation $donation): array => [
                    'id' => $donation->id,
                    'name' => $donation->is_anonymous ? null : $donation->donor?->name,
                    'amount' => $donation->amount,
                    'currency' => $donation->currency,
                    'donated_at' => $donation->donated_at?->toDateString(),
                ]),
            'updates' => $campaign->updates()
                ->latest()
                ->take(10)
                ->get()
                ->map(fn ($update): array => [
                    'id' => $update->id,
                    'title' => $update->title,
                    'body' => $update->body,
                    'posted_at' => $update->created_at->toDateString(),
                ]),
            'acceptsDonations' => $campaign->status === Campaign::STATUS_ACTIVE,
            // A donation widget can deep-link with a pre-selected amount (?amount=50).
            'presetAmount' => $request->integer('amount') > 0
                ? $request->integer('amount') * 100
                : null,
            'paymentMode' => match (true) {
                $checkout->enabled() => 'stripe',
                $paypal->enabled() => 'paypal',
                PaymentGateway::current()->usesOffline() => 'offline',
                default => 'demo',
            },
            // Populated only on the redirect right after a successful gift.
            'justDonated' => $request->session()->get('just_donated'),
            // Populated after an offline pledge (awaiting manual confirmation).
            'pledged' => $request->session()->get('pledged'),
            'cancelled' => (bool) $request->session()->get('donation_cancelled'),
        ]);
    }

    public function donate(PublicDonationRequest $request, Campaign $campaign, DonationCheckout $checkout, PayPalCheckout $paypal): HttpResponse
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
        $gateway = PaymentGateway::current();
        $usingStripe = $checkout->enabled();
        $usingPayPal = $paypal->enabled();
        $offline = $gateway->usesOffline();
        $recurring = $data['frequency'] !== Donation::FREQUENCY_ONE_TIME;

        $donation = Donation::create([
            'campaign_id' => $campaign->id,
            'donor_id' => $donor?->id,
            'amount' => $amount,
            'currency' => $campaign->currency,
            'frequency' => $data['frequency'],
            // Pending until the gateway confirms or (offline) an admin marks it
            // paid; instantly completed in demo mode.
            'status' => ($usingStripe || $usingPayPal || $offline) ? Donation::STATUS_PENDING : Donation::STATUS_COMPLETED,
            'is_anonymous' => $isAnonymous || $donor === null,
            'payment_method' => match (true) {
                $usingStripe => 'stripe',
                $usingPayPal => 'paypal',
                $offline => 'offline',
                default => 'online',
            },
            'message' => $data['message'] ?? null,
            'donated_at' => now(),
        ]);

        // Offline pledge: no gateway charge. Record it as pending and hand the donor
        // the tenant's payment instructions; an admin confirms it once funds arrive.
        if ($offline) {
            return redirect()
                ->route('public.campaign.show', $campaign)
                ->with('pledged', [
                    'amount' => $amount,
                    'currency' => $campaign->currency,
                    'instructions' => $gateway->instructions,
                ]);
        }

        // A recurring gift schedules local renewals in every non-Stripe mode
        // (Stripe drives its own subscription).
        if ($recurring && ! $usingStripe) {
            $this->startRecurring($campaign, $donor, $amount, $data['frequency']);
        }

        // PayPal: send the donor to the approval page; captured on return.
        if ($usingPayPal) {
            return Inertia::location($paypal->start($donation, $campaign));
        }

        if (! $usingStripe) {
            // Demo mode: no real charge — complete instantly and receipt it.
            $this->emailReceipt($donation);

            return redirect()
                ->route('public.campaign.show', $campaign)
                ->with('just_donated', ['amount' => $amount, 'currency' => $campaign->currency]);
        }

        if ($recurring) {
            $this->startRecurring($campaign, $donor, $amount, $data['frequency']);
        }

        // Leave for Stripe's hosted checkout; Inertia turns this into a full-page
        // client-side redirect (X-Inertia-Location).
        return Inertia::location($checkout->start($donation, $campaign));
    }

    /**
     * Issue and email a tax receipt for a completed gift.
     */
    private function emailReceipt(Donation $donation): void
    {
        app(SendDonationReceipt::class)->handle($donation);
    }

    /**
     * Create the recurring-donation record that schedules future renewals.
     */
    private function startRecurring(Campaign $campaign, ?Donor $donor, int $amount, string $frequency): void
    {
        $recurring = new RecurringDonation([
            'campaign_id' => $campaign->id,
            'donor_id' => $donor?->id,
            'amount' => $amount,
            'currency' => $campaign->currency,
            'frequency' => $frequency,
            'status' => RecurringDonation::STATUS_ACTIVE,
            'last_charged_at' => now(),
            'manage_token' => RecurringDonation::generateToken(),
        ]);
        $recurring->next_charge_at = $recurring->nextChargeDate(now());
        $recurring->save();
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
        $this->emailReceipt($donation);

        $request->session()->flash('just_donated', [
            'amount' => $donation->amount,
            'currency' => $donation->currency,
        ]);
    }

    /**
     * Capture a returned PayPal order and complete the matching pending donation.
     */
    private function finalizeReturnedPayPal(
        Request $request,
        Campaign $campaign,
        PayPalCheckout $paypal,
        string $orderId,
    ): void {
        $donation = Donation::query()
            ->where('campaign_id', $campaign->id)
            ->where('transaction_reference', $orderId)
            ->where('status', Donation::STATUS_PENDING)
            ->first();

        if ($donation === null || ! $paypal->capture($orderId)) {
            return;
        }

        $donation->update(['status' => Donation::STATUS_COMPLETED]);
        $this->emailReceipt($donation);

        $request->session()->flash('just_donated', [
            'amount' => $donation->amount,
            'currency' => $donation->currency,
        ]);
    }
}

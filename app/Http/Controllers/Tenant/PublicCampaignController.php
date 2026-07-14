<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\SendDonationNotifications;
use App\Actions\SendDonationReceipt;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicDonationRequest;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\P2PPage;
use App\Models\PaymentGateway;
use App\Models\Receipt;
use App\Models\RecurringDonation;
use App\Support\Payments\DonationCheckout;
use App\Support\Payments\PayPalCheckout;
use App\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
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
    /**
     * The tenant's public campaign directory — every active or completed
     * campaign, shown on their own subdomain (e.g. acme.localhost/c).
     */
    public function index(): Response
    {
        $campaigns = Campaign::query()
            ->whereIn('status', [Campaign::STATUS_ACTIVE, Campaign::STATUS_COMPLETED])
            ->withSum(['donations as raised' => fn ($q) => $q->where('status', Donation::STATUS_COMPLETED)], 'amount')
            ->withCount(['donations as donations_count' => fn ($q) => $q->where('status', Donation::STATUS_COMPLETED)])
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [Campaign::STATUS_ACTIVE])
            ->latest()
            ->get()
            ->map(fn (Campaign $campaign): array => [
                'title' => $campaign->title,
                'slug' => $campaign->slug,
                'summary' => $campaign->summary,
                'goal_amount' => $campaign->goal_amount,
                'currency' => $campaign->currency,
                'status' => $campaign->status,
                'image_url' => $campaign->imageUrl(),
                'raised' => (int) ($campaign->getAttribute('raised') ?? 0),
                'donations_count' => (int) $campaign->getAttribute('donations_count'),
                'deadline' => $campaign->deadline?->toDateString(),
            ]);

        $listUrl = url('/c');

        return Inertia::render('public/campaigns', [
            'tenant' => [
                'name' => tenant()->name,
                'branding' => tenant()->branding(),
            ],
            'seo' => [
                'title' => 'Campaigns · '.tenant()->name,
                'description' => 'Support '.tenant()->name.' — browse and give to our active fundraising campaigns.',
                'canonical' => $listUrl,
                'url' => $listUrl,
            ],
            'campaigns' => $campaigns,
            'stats' => [
                'total_raised' => (int) Campaign::query()
                    ->join('donations', 'donations.campaign_id', '=', 'campaigns.id')
                    ->where('donations.status', Donation::STATUS_COMPLETED)
                    ->sum('donations.amount'),
                'campaigns' => $campaigns->count(),
            ],
        ]);
    }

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
            $donation = $this->finalizeReturnedCheckout($campaign, $checkout, $checkoutParam);

            return $donation !== null
                ? redirect()->to($this->thankYouUrl($donation))
                : redirect()->to('/c/'.$campaign->slug);
        }

        // Handle the return trip from PayPal (approve → return_url?token=ORDER_ID).
        $paypalParam = $request->query('paypal');

        if (is_string($paypalParam) && $paypalParam === 'cancelled') {
            return redirect()->to('/c/'.$campaign->slug)->with('donation_cancelled', true);
        }

        $paypalOrder = $request->query('token');

        if (is_string($paypalOrder) && $paypalOrder !== '') {
            $donation = $this->finalizeReturnedPayPal($campaign, $paypal, $paypalOrder);

            return $donation !== null
                ? redirect()->to($this->thankYouUrl($donation))
                : redirect()->to('/c/'.$campaign->slug);
        }

        // Record the page view + its traffic source for per-campaign analytics,
        // and remember the first-touch source so a later gift is attributed to it.
        $this->recordVisit($request, $campaign);
        $this->captureAttribution($request, $campaign);
        $this->captureP2p($request, $campaign);

        return Inertia::render('public/campaign', [
            'tenant' => [
                'name' => tenant()->name,
                'branding' => tenant()->branding(),
                'white_label' => tenant()->whiteLabel(),
                'push_public_key' => ($vapid = (string) PlatformSettings::get('vapid_public_key')) !== '' ? $vapid : null,
            ],
            'seo' => $this->seoPayload($campaign),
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
            // Peer-to-peer: the "start your own page" link + the fundraiser the
            // visitor is currently supporting (first-touch), for a banner.
            'p2p' => [
                'start_url' => '/c/'.$campaign->slug.'/start',
                'fundraiser' => $this->currentP2pFundraiser($request, $campaign),
            ],
            // Top individual fundraisers for this campaign.
            'leaderboard' => $this->p2pLeaderboard($campaign),
        ]);
    }

    /**
     * The top peer-to-peer fundraisers for a campaign, by amount raised.
     *
     * @return list<array{name: string, title: string, slug: string, raised: int}>
     */
    private function p2pLeaderboard(Campaign $campaign): array
    {
        $rows = [];

        $pages = P2PPage::query()
            ->where('campaign_id', $campaign->id)
            ->where('status', P2PPage::STATUS_ACTIVE)
            ->withSum(
                ['donations as raised' => fn ($query) => $query->where('status', Donation::STATUS_COMPLETED)],
                'amount',
            )
            ->orderByDesc('raised')
            ->take(5)
            ->get();

        foreach ($pages as $page) {
            $raised = (int) ($page->getAttribute('raised') ?? 0);

            if ($raised > 0) {
                $rows[] = [
                    'name' => $page->fundraiser_name,
                    'title' => $page->title,
                    'slug' => $page->slug,
                    'raised' => $raised,
                ];
            }
        }

        return $rows;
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

        $attribution = $this->attributionFor($request, $campaign);

        $donation = Donation::create([
            'campaign_id' => $campaign->id,
            'p2p_page_id' => $this->p2pPageIdFor($request, $campaign),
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
            // First-touch traffic source that drove this gift.
            'utm_source' => $attribution['utm_source'],
            'utm_medium' => $attribution['utm_medium'],
            'utm_campaign' => $attribution['utm_campaign'],
            'referrer_host' => $attribution['referrer_host'],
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

            return redirect()->to($this->thankYouUrl($donation));
        }

        if ($recurring) {
            $this->startRecurring($campaign, $donor, $amount, $data['frequency']);
        }

        // Leave for Stripe's hosted checkout; Inertia turns this into a full-page
        // client-side redirect (X-Inertia-Location).
        return Inertia::location($checkout->start($donation, $campaign));
    }

    /**
     * The post-donation thank-you page: gift summary + a downloadable receipt.
     * Reached via a short-lived signed URL after a gift completes.
     */
    public function thankYou(Donation $donation): Response
    {
        abort_unless($donation->status === Donation::STATUS_COMPLETED, 404);

        $donation->loadMissing('campaign', 'donor');
        $receipt = Receipt::forDonation($donation);

        $donorName = ($donation->is_anonymous || $donation->donor_id === null)
            ? null
            : $donation->donor->name;

        return Inertia::render('public/thank-you', [
            'tenant' => [
                'name' => tenant()->name,
                'branding' => tenant()->branding(),
            ],
            'donation' => [
                'amount' => $donation->amount,
                'currency' => $donation->currency,
                'frequency' => $donation->frequency,
                'donor_name' => $donorName,
                'campaign_title' => $donation->campaign->title,
                'campaign_slug' => $donation->campaign->slug,
                'date' => ($donation->donated_at ?? now())->format('F j, Y'),
                'reference' => $receipt->reference(),
            ],
            'receipt' => [
                'view_url' => '/r/'.$receipt->token,
                'pdf_url' => '/r/'.$receipt->token.'/pdf',
            ],
            'campaignsUrl' => url('/c'),
        ]);
    }

    /**
     * SEO metadata for the public campaign page.
     *
     * @return array{title: string, description: string|null, canonical: string, url: string, image: string|null}
     */
    private function seoPayload(Campaign $campaign): array
    {
        $url = url('/c/'.$campaign->slug);

        return [
            'title' => $campaign->seoTitle().' · '.tenant()->name,
            'description' => $campaign->seoDescription(),
            'canonical' => $url,
            'url' => $url,
            'image' => $campaign->imageUrl() !== null ? url($campaign->imageUrl()) : null,
        ];
    }

    /**
     * Best-effort: log the page view with its traffic source. Never blocks the
     * page render.
     */
    private function recordVisit(Request $request, Campaign $campaign): void
    {
        try {
            $referer = $request->headers->get('referer');
            $host = is_string($referer) ? parse_url($referer, PHP_URL_HOST) : null;

            $campaign->visits()->create([
                'referrer_host' => is_string($host) ? Str::limit($host, 250, '') : null,
                'utm_source' => $this->utm($request, 'utm_source'),
                'utm_medium' => $this->utm($request, 'utm_medium'),
                'utm_campaign' => $this->utm($request, 'utm_campaign'),
                'visited_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function utm(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && $value !== ''
            ? Str::limit($value, 120, '')
            : null;
    }

    /**
     * Remember the FIRST source that brought this visitor to the campaign, in the
     * session, so a donation made later in the flow (even after a gateway
     * round-trip) is attributed to it. Only a real signal (a UTM tag or an
     * external referrer) is stored; plain direct visits leave it empty.
     */
    private function captureAttribution(Request $request, Campaign $campaign): void
    {
        $key = 'donation_attribution.'.$campaign->id;

        if ($request->session()->has($key)) {
            return; // first-touch wins
        }

        $referer = $request->headers->get('referer');
        $host = is_string($referer) ? parse_url($referer, PHP_URL_HOST) : null;
        $external = is_string($host) && $host !== $request->getHost()
            ? Str::limit($host, 250, '')
            : null;

        $attribution = [
            'utm_source' => $this->utm($request, 'utm_source'),
            'utm_medium' => $this->utm($request, 'utm_medium'),
            'utm_campaign' => $this->utm($request, 'utm_campaign'),
            'referrer_host' => $external,
        ];

        if (count(array_filter($attribution)) === 0) {
            return; // nothing worth attributing (direct visit)
        }

        $request->session()->put($key, $attribution);
    }

    /**
     * The stored first-touch attribution for a campaign (empty if direct).
     *
     * @return array{utm_source: ?string, utm_medium: ?string, utm_campaign: ?string, referrer_host: ?string}
     */
    private function attributionFor(Request $request, Campaign $campaign): array
    {
        /** @var array<string, string|null> $stored */
        $stored = $request->session()->get('donation_attribution.'.$campaign->id, []);

        return [
            'utm_source' => $stored['utm_source'] ?? null,
            'utm_medium' => $stored['utm_medium'] ?? null,
            'utm_campaign' => $stored['utm_campaign'] ?? null,
            'referrer_host' => $stored['referrer_host'] ?? null,
        ];
    }

    /**
     * Remember (first-touch) the peer-to-peer page a visitor arrived through
     * (`?p2p={slug}`), so a later gift is attributed to that fundraiser.
     */
    private function captureP2p(Request $request, Campaign $campaign): void
    {
        $slug = $request->query('p2p');
        $key = 'p2p_attribution.'.$campaign->id;

        if (! is_string($slug) || $slug === '' || $request->session()->has($key)) {
            return;
        }

        $pageId = P2PPage::query()
            ->where('campaign_id', $campaign->id)
            ->where('slug', $slug)
            ->value('id');

        if ($pageId !== null) {
            $request->session()->put($key, (int) $pageId);
        }
    }

    private function p2pPageIdFor(Request $request, Campaign $campaign): ?int
    {
        $id = $request->session()->get('p2p_attribution.'.$campaign->id);

        return is_int($id) ? $id : null;
    }

    /**
     * The name of the peer-to-peer fundraiser the visitor is currently supporting,
     * or null.
     */
    private function currentP2pFundraiser(Request $request, Campaign $campaign): ?string
    {
        $id = $this->p2pPageIdFor($request, $campaign);

        if ($id === null) {
            return null;
        }

        $name = P2PPage::whereKey($id)->value('fundraiser_name');

        return is_string($name) ? $name : null;
    }

    /**
     * Post-completion side effects for a gift: the tax receipt plus the donor
     * thank-you and owner "new donation" notifications.
     */
    private function emailReceipt(Donation $donation): void
    {
        app(SendDonationReceipt::class)->handle($donation);
        app(SendDonationNotifications::class)->handle($donation);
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
        Campaign $campaign,
        DonationCheckout $checkout,
        string $sessionId,
    ): ?Donation {
        $donation = Donation::query()
            ->where('campaign_id', $campaign->id)
            ->where('transaction_reference', $sessionId)
            ->where('status', Donation::STATUS_PENDING)
            ->first();

        if ($donation === null || ! $checkout->sessionIsPaid($sessionId)) {
            return null;
        }

        $donation->update(['status' => Donation::STATUS_COMPLETED]);
        $this->emailReceipt($donation);

        return $donation;
    }

    /**
     * Capture a returned PayPal order and complete the matching pending donation.
     */
    private function finalizeReturnedPayPal(
        Campaign $campaign,
        PayPalCheckout $paypal,
        string $orderId,
    ): ?Donation {
        $donation = Donation::query()
            ->where('campaign_id', $campaign->id)
            ->where('transaction_reference', $orderId)
            ->where('status', Donation::STATUS_PENDING)
            ->first();

        if ($donation === null || ! $paypal->capture($orderId)) {
            return null;
        }

        $donation->update(['status' => Donation::STATUS_COMPLETED]);
        $this->emailReceipt($donation);

        return $donation;
    }

    /**
     * A short-lived signed URL to the post-donation thank-you page.
     */
    private function thankYouUrl(Donation $donation): string
    {
        return URL::temporarySignedRoute(
            'public.donation.thankyou',
            now()->addDay(),
            ['donation' => $donation->getKey()],
        );
    }
}

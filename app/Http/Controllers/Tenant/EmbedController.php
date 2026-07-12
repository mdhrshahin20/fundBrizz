<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Donation;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Embeddable donation widgets. Nonprofits paste a snippet on their own website;
 * it loads a lightweight, self-contained (no JS framework, no Vite) branded
 * widget in an iframe that deep-links back to the hosted campaign page.
 *
 * Widget types: card, thermometer, ticker (recent donors), qr, and a popup
 * launcher handled by the JS loader. All responses are frameable from any origin.
 */
class EmbedController extends Controller
{
    /** Preset donation amounts (cents) offered on the card. */
    private const PRESETS = [2500, 5000, 10000];

    /**
     * The standalone donation card (default widget).
     */
    public function card(Request $request, Campaign $campaign): Response
    {
        $this->abortUnlessShareable($campaign);

        $brand = $this->brandColor($request);
        $money = $this->moneyFormatter($campaign->currency);

        return $this->frameable(response()->view('embed.card', [
            'brand' => $brand,
            'orgName' => tenant()->name,
            'logo' => tenant()->logo_url,
            'campaign' => $campaign,
            'raised' => $campaign->raisedAmount(),
            'goal' => $campaign->goal_amount,
            'percent' => $this->percent($campaign),
            'presets' => self::PRESETS,
            'money' => $money,
            'donateUrl' => tenant()->url('/c/'.$campaign->slug),
            'statsUrl' => tenant()->url('/embed/c/'.$campaign->slug.'/stats'),
            'accepts' => $campaign->status === Campaign::STATUS_ACTIVE,
        ]));
    }

    /**
     * A compact goal thermometer that polls live totals.
     */
    public function thermometer(Request $request, Campaign $campaign): Response
    {
        $this->abortUnlessShareable($campaign);

        $money = $this->moneyFormatter($campaign->currency);

        return $this->frameable(response()->view('embed.thermometer', [
            'brand' => $this->brandColor($request),
            'orgName' => tenant()->name,
            'campaign' => $campaign,
            'raised' => $campaign->raisedAmount(),
            'goal' => $campaign->goal_amount,
            'percent' => $this->percent($campaign),
            'supporters' => $this->supporters($campaign),
            'money' => $money,
            'donateUrl' => tenant()->url('/c/'.$campaign->slug),
            'statsUrl' => tenant()->url('/embed/c/'.$campaign->slug.'/stats'),
        ]));
    }

    /**
     * A rotating "recent supporters" ticker that polls live gifts.
     */
    public function ticker(Request $request, Campaign $campaign): Response
    {
        $this->abortUnlessShareable($campaign);

        $money = $this->moneyFormatter($campaign->currency);

        return $this->frameable(response()->view('embed.ticker', [
            'brand' => $this->brandColor($request),
            'orgName' => tenant()->name,
            'campaign' => $campaign,
            'recent' => $this->recentDonors($campaign),
            'money' => $money,
            'donateUrl' => tenant()->url('/c/'.$campaign->slug),
            'statsUrl' => tenant()->url('/embed/c/'.$campaign->slug.'/stats'),
        ]));
    }

    /**
     * A scannable QR code (inline SVG) linking to the donation page.
     */
    public function qr(Request $request, Campaign $campaign): Response
    {
        $this->abortUnlessShareable($campaign);

        $donateUrl = tenant()->url('/c/'.$campaign->slug);

        return $this->frameable(response()->view('embed.qr', [
            'brand' => $this->brandColor($request),
            'orgName' => tenant()->name,
            'campaign' => $campaign,
            'donateUrl' => $donateUrl,
            'qrSvg' => $this->qrSvg($donateUrl),
        ]));
    }

    /**
     * Live totals for polling widgets. CORS-open so it can be fetched from any
     * third-party site hosting the widget.
     */
    public function stats(Campaign $campaign): JsonResponse
    {
        $this->abortUnlessShareable($campaign);

        $money = $this->moneyFormatter($campaign->currency);

        return response()
            ->json([
                'raised' => $campaign->raisedAmount(),
                'raised_formatted' => $money($campaign->raisedAmount()),
                'goal' => $campaign->goal_amount,
                'goal_formatted' => $money($campaign->goal_amount),
                'percent' => $this->percent($campaign),
                'currency' => $campaign->currency,
                'supporters' => $this->supporters($campaign),
                'accepts' => $campaign->status === Campaign::STATUS_ACTIVE,
                'recent' => array_map(fn (array $d): array => [
                    'name' => $d['name'],
                    'amount' => $money($d['amount']),
                    'when' => $d['when'],
                ], $this->recentDonors($campaign)),
            ])
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Cache-Control', 'public, max-age=15');
    }

    /**
     * The JS loader a site pastes once. It turns every
     * `<div class="fundraise-widget" data-campaign="slug" data-widget="type">`
     * into the right async, auto-sizing iframe (or a popup launcher).
     */
    public function script(): Response
    {
        $base = rtrim((string) tenant()->url('/'), '/');

        $js = <<<JS
        (function () {
            var BASE = "{$base}";
            var PATHS = { card: '', thermometer: '/thermometer', ticker: '/ticker', qr: '/qr' };
            var SIZES = {
                card: { w: 420, h: 520 },
                thermometer: { w: 460, h: 210 },
                ticker: { w: 460, h: 150 },
                qr: { w: 300, h: 360 }
            };

            function frameUrl(slug, type, color) {
                var url = BASE + '/embed/c/' + encodeURIComponent(slug) + (PATHS[type] || '');
                if (color) url += '?color=' + encodeURIComponent(color.replace('#', ''));
                return url;
            }

            function makeFrame(slug, type, color, size) {
                var iframe = document.createElement('iframe');
                iframe.src = frameUrl(slug, type, color);
                iframe.setAttribute('title', 'Donation widget');
                iframe.setAttribute('loading', 'lazy');
                iframe.setAttribute('scrolling', 'no');
                iframe.style.width = '100%';
                iframe.style.maxWidth = size.w + 'px';
                iframe.style.height = size.h + 'px';
                iframe.style.border = '0';
                iframe.style.overflow = 'hidden';
                iframe.dataset.slug = slug;
                return iframe;
            }

            function mountInline(el, slug, type, color) {
                var size = SIZES[type] || SIZES.card;
                el.appendChild(makeFrame(slug, type, color, size));
            }

            function mountPopup(el, slug, color, label) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = label || 'Donate';
                btn.style.cssText = 'cursor:pointer;font:600 15px system-ui,sans-serif;color:#fff;border:0;'
                    + 'border-radius:999px;padding:12px 24px;box-shadow:0 4px 14px rgba(0,0,0,.18);'
                    + 'background:' + (color || '#10b981') + ';';
                btn.addEventListener('click', function () { openModal(slug, color); });
                el.appendChild(btn);
            }

            function openModal(slug, color) {
                var overlay = document.createElement('div');
                overlay.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(15,23,42,.6);'
                    + 'display:flex;align-items:center;justify-content:center;padding:16px;';
                var wrap = document.createElement('div');
                wrap.style.cssText = 'position:relative;width:100%;max-width:420px;';
                var close = document.createElement('button');
                close.type = 'button';
                close.innerHTML = '&times;';
                close.setAttribute('aria-label', 'Close');
                close.style.cssText = 'position:absolute;top:-14px;right:-14px;width:32px;height:32px;border-radius:999px;'
                    + 'border:0;cursor:pointer;background:#fff;color:#0f172a;font-size:20px;line-height:1;'
                    + 'box-shadow:0 2px 8px rgba(0,0,0,.2);';
                close.addEventListener('click', function () { document.body.removeChild(overlay); });
                overlay.addEventListener('click', function (e) {
                    if (e.target === overlay) document.body.removeChild(overlay);
                });
                wrap.appendChild(makeFrame(slug, 'card', color, SIZES.card));
                wrap.appendChild(close);
                overlay.appendChild(wrap);
                document.body.appendChild(overlay);
            }

            function mount(el) {
                if (el.getAttribute('data-mounted')) return;
                el.setAttribute('data-mounted', '1');
                var slug = el.getAttribute('data-campaign');
                if (!slug) return;
                var type = el.getAttribute('data-widget') || 'card';
                var color = el.getAttribute('data-color') || '';
                if (type === 'popup') {
                    mountPopup(el, slug, color, el.getAttribute('data-label'));
                } else {
                    mountInline(el, slug, type, color);
                }
            }

            function mountAll() {
                var nodes = document.querySelectorAll('.fundraise-widget');
                for (var i = 0; i < nodes.length; i++) mount(nodes[i]);
            }

            window.addEventListener('message', function (e) {
                if (!e.data || e.data.type !== 'fundraise-embed-height') return;
                var frames = document.querySelectorAll('.fundraise-widget iframe, iframe[data-slug]');
                for (var i = 0; i < frames.length; i++) {
                    if (frames[i].contentWindow === e.source) {
                        frames[i].style.height = e.data.height + 'px';
                    }
                }
            });

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', mountAll);
            } else {
                mountAll();
            }
        })();
        JS;

        return response($js, 200, [
            'Content-Type' => 'application/javascript',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    private function abortUnlessShareable(Campaign $campaign): void
    {
        abort_unless(
            in_array($campaign->status, [Campaign::STATUS_ACTIVE, Campaign::STATUS_COMPLETED], true),
            404,
        );
    }

    /**
     * Add headers that permit embedding on any third-party site.
     */
    private function frameable(Response $response): Response
    {
        return $response
            ->header('Content-Security-Policy', 'frame-ancestors *')
            ->withHeaders(['X-Frame-Options' => '']);
    }

    /**
     * Resolve the widget accent: a validated ?color= override, else tenant brand.
     */
    private function brandColor(Request $request): string
    {
        $color = ltrim((string) $request->query('color', ''), '#');

        return preg_match('/^[0-9a-fA-F]{6}$/', $color) === 1
            ? '#'.strtolower($color)
            : tenant()->primaryColor();
    }

    private function percent(Campaign $campaign): int
    {
        return $campaign->goal_amount > 0
            ? min(100, (int) round($campaign->raisedAmount() / $campaign->goal_amount * 100))
            : 0;
    }

    private function supporters(Campaign $campaign): int
    {
        return (int) $campaign->donations()
            ->where('status', Donation::STATUS_COMPLETED)
            ->count();
    }

    /**
     * The most recent completed gifts (anonymous names nulled).
     *
     * @return array<int, array{name: string|null, amount: int, when: string|null}>
     */
    private function recentDonors(Campaign $campaign): array
    {
        return $campaign->donations()
            ->where('status', Donation::STATUS_COMPLETED)
            ->with('donor:id,name')
            ->latest('donated_at')
            ->latest('id')
            ->take(8)
            ->get()
            ->map(fn (Donation $d): array => [
                'name' => $d->is_anonymous ? null : $d->donor?->name,
                'amount' => $d->amount,
                'when' => $d->donated_at?->format('M j'),
            ])
            ->all();
    }

    /**
     * @return callable(int): string
     */
    private function moneyFormatter(string $currency): callable
    {
        return function (int $cents) use ($currency): string {
            $formatted = number_format($cents / 100, $cents % 100 === 0 ? 0 : 2);

            return $currency === 'USD' ? '$'.$formatted : $currency.' '.$formatted;
        };
    }

    /**
     * A self-contained inline SVG QR code for a URL (no XML prolog).
     */
    private function qrSvg(string $url): string
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle(220, 1),
            new SvgImageBackEnd,
        ));

        return Str::after($writer->writeString($url), "?>\n");
    }
}

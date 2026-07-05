<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Illuminate\Http\Response;

/**
 * Embeddable donation widgets. Nonprofits paste a snippet on their own website;
 * it loads a lightweight, self-contained (no JS framework, no Vite) branded
 * donation card in an iframe that deep-links back to the hosted campaign page.
 *
 * These responses are intentionally frameable from any origin.
 */
class EmbedController extends Controller
{
    /**
     * The standalone donation card, rendered as a plain Blade page so it loads
     * fast and without the app's JS bundle.
     */
    public function card(Campaign $campaign): Response
    {
        abort_unless(
            in_array($campaign->status, [Campaign::STATUS_ACTIVE, Campaign::STATUS_COMPLETED], true),
            404,
        );

        $tenant = tenant();
        $raised = $campaign->raisedAmount();
        $goal = $campaign->goal_amount;
        $currency = $campaign->currency;

        $money = function (int $cents) use ($currency): string {
            $formatted = number_format($cents / 100, $cents % 100 === 0 ? 0 : 2);

            return $currency === 'USD' ? '$'.$formatted : $currency.' '.$formatted;
        };

        return response()
            ->view('embed.card', [
                'brand' => $tenant->primaryColor(),
                'orgName' => $tenant->name,
                'logo' => $tenant->logo_url,
                'campaign' => $campaign,
                'raised' => $raised,
                'goal' => $goal,
                'percent' => $goal > 0 ? min(100, (int) round($raised / $goal * 100)) : 0,
                'presets' => [2500, 5000, 10000],
                'money' => $money,
                'donateUrl' => $tenant->url('/c/'.$campaign->slug),
                'accepts' => $campaign->status === Campaign::STATUS_ACTIVE,
            ])
            // Permit embedding on any third-party site.
            ->header('Content-Security-Policy', 'frame-ancestors *')
            ->withHeaders(['X-Frame-Options' => '']);
    }

    /**
     * The JS loader a site pastes once. It turns every
     * `<div class="fundraise-widget" data-campaign="slug">` into a responsive,
     * auto-sizing iframe pointing back at this tenant.
     */
    public function script(): Response
    {
        $base = rtrim((string) tenant()->url('/'), '/');

        $js = <<<JS
        (function () {
            var BASE = "{$base}";

            function mount(el) {
                if (el.getAttribute('data-mounted')) return;
                el.setAttribute('data-mounted', '1');
                var slug = el.getAttribute('data-campaign');
                if (!slug) return;

                var iframe = document.createElement('iframe');
                iframe.src = BASE + '/embed/c/' + encodeURIComponent(slug);
                iframe.setAttribute('title', 'Donation widget');
                iframe.setAttribute('loading', 'lazy');
                iframe.style.width = '100%';
                iframe.style.maxWidth = '420px';
                iframe.style.height = '520px';
                iframe.style.border = '0';
                iframe.style.overflow = 'hidden';
                iframe.setAttribute('scrolling', 'no');
                iframe.dataset.slug = slug;
                el.appendChild(iframe);
            }

            function mountAll() {
                var nodes = document.querySelectorAll('.fundraise-widget');
                for (var i = 0; i < nodes.length; i++) mount(nodes[i]);
            }

            window.addEventListener('message', function (e) {
                if (!e.data || e.data.type !== 'fundraise-embed-height') return;
                var frames = document.querySelectorAll('.fundraise-widget iframe');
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
}

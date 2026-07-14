<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Support\Qr;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Scan-to-donate QR codes for in-person fundraising: a gallery of per-campaign
 * codes, a print-ready poster, and a raw SVG download. Reuses {@see Qr} (no new
 * deps) and links straight to the public hosted donation pages.
 */
class QrController extends Controller
{
    public function index(): InertiaResponse
    {
        $campaigns = Campaign::query()
            ->orderByDesc('created_at')
            ->take(60)
            ->get(['id', 'title', 'slug', 'status'])
            ->map(function (Campaign $campaign): array {
                $url = $this->donateUrl($campaign);

                return [
                    'id' => $campaign->id,
                    'title' => $campaign->title,
                    'slug' => $campaign->slug,
                    'status' => $campaign->status,
                    'donate_url' => $url,
                    'qr' => Qr::svg($url, 168),
                ];
            })
            ->all();

        $orgUrl = (string) tenant()->url('/c');

        return Inertia::render('tenant/qr-posters', [
            'campaigns' => $campaigns,
            'org' => [
                'donate_url' => $orgUrl,
                'qr' => Qr::svg($orgUrl, 168),
            ],
        ]);
    }

    /**
     * A full-page, print-optimized poster for a single campaign.
     */
    public function poster(Campaign $campaign): Response
    {
        $url = $this->donateUrl($campaign);

        return response()->view('qr.poster', [
            'orgName' => (string) tenant()->name,
            'logoUrl' => tenant()->branding()['logo_url'],
            'color' => tenant()->branding()['primary_color'],
            'title' => $campaign->title,
            'summary' => $campaign->summary,
            'donateUrl' => $url,
            'displayUrl' => $this->displayUrl($url),
            'qrSvg' => Qr::svg($url, 340),
        ]);
    }

    /**
     * The campaign QR as a downloadable SVG file.
     */
    public function download(Campaign $campaign): Response
    {
        $svg = Qr::svg($this->donateUrl($campaign), 600);

        return response($svg)
            ->header('Content-Type', 'image/svg+xml')
            ->header('Content-Disposition', 'attachment; filename="'.$campaign->slug.'-qr.svg"');
    }

    private function donateUrl(Campaign $campaign): string
    {
        return (string) tenant()->url('/c/'.$campaign->slug);
    }

    /**
     * A tidy, protocol-stripped version of the URL for print.
     */
    private function displayUrl(string $url): string
    {
        return Str::of($url)->after('://')->rtrim('/')->value();
    }
}

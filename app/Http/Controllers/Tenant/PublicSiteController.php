<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Support\TenantSite;
use Illuminate\Http\Response;

/**
 * Machine-readable representations of a tenant's public site: an `llms.txt`
 * summary for AI answer engines and an XML sitemap for crawlers (AEO + SEO).
 */
class PublicSiteController extends Controller
{
    /**
     * An llms.txt — a concise, structured Markdown summary of the organization
     * and its campaigns that answer engines can ingest.
     */
    public function llms(): Response
    {
        $tenant = tenant();
        $content = TenantSite::content($tenant);
        $home = rtrim((string) $tenant->url(), '/');

        $lines = ['# '.$tenant->name, ''];
        $lines[] = '> '.($content['subheadline'] ?? $content['headline']);
        $lines[] = '';

        if ($content['about_body'] !== null) {
            $lines[] = $content['about_body'];
            $lines[] = '';
        }

        $campaigns = Campaign::query()
            ->where('status', Campaign::STATUS_ACTIVE)
            ->orderBy('title')
            ->get();

        if ($campaigns->isNotEmpty()) {
            $lines[] = '## Campaigns';
            foreach ($campaigns as $campaign) {
                $summary = is_string($campaign->summary) && $campaign->summary !== ''
                    ? ': '.$campaign->summary
                    : '';
                $lines[] = '- ['.$campaign->title.']('.$home.'/c/'.$campaign->slug.')'.$summary;
            }
            $lines[] = '';
        }

        $faqs = TenantSite::faqs($tenant);
        if ($faqs !== []) {
            $lines[] = '## FAQ';
            foreach ($faqs as $faq) {
                $lines[] = '### '.$faq['question'];
                $lines[] = $faq['answer'];
                $lines[] = '';
            }
        }

        $lines[] = '## Links';
        $lines[] = '- Home: '.$home.'/';
        $lines[] = '- Campaigns: '.$home.'/c';

        return response(implode("\n", $lines))
            ->header('Content-Type', 'text/plain; charset=utf-8');
    }

    /**
     * An XML sitemap of the home page, campaign directory, and every active or
     * completed campaign.
     */
    public function sitemap(): Response
    {
        $home = rtrim((string) tenant()->url(), '/');

        $urls = [
            ['loc' => $home.'/', 'priority' => '1.0'],
            ['loc' => $home.'/c', 'priority' => '0.9'],
        ];

        $campaigns = Campaign::query()
            ->whereIn('status', [Campaign::STATUS_ACTIVE, Campaign::STATUS_COMPLETED])
            ->get(['slug', 'updated_at']);

        foreach ($campaigns as $campaign) {
            $urls[] = [
                'loc' => $home.'/c/'.$campaign->slug,
                'priority' => '0.8',
                'lastmod' => $campaign->updated_at?->toAtomString(),
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $url) {
            $xml .= '  <url>'."\n";
            $xml .= '    <loc>'.e($url['loc']).'</loc>'."\n";
            if (! empty($url['lastmod'])) {
                $xml .= '    <lastmod>'.$url['lastmod'].'</lastmod>'."\n";
            }
            $xml .= '    <priority>'.$url['priority'].'</priority>'."\n";
            $xml .= '  </url>'."\n";
        }
        $xml .= '</urlset>';

        return response($xml)->header('Content-Type', 'application/xml');
    }
}

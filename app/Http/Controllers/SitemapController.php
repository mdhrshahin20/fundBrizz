<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use Illuminate\Http\Response;

/**
 * A minimal XML sitemap of the public marketing pages + published blog posts,
 * to help search engines discover and index content.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [];

        foreach (['/', '/product', '/features', '/pricing', '/use-cases', '/integrations', '/security', '/about', '/contact', '/blog'] as $path) {
            $urls[] = ['loc' => url($path), 'lastmod' => null];
        }

        BlogPost::query()
            ->published()
            ->where('noindex', false)
            ->latest('published_at')
            ->get(['slug', 'updated_at'])
            ->each(function (BlogPost $post) use (&$urls): void {
                $urls[] = [
                    'loc' => url($post->url),
                    'lastmod' => $post->updated_at?->toAtomString(),
                ];
            });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($u['loc']).'</loc>';
            if ($u['lastmod'] !== null) {
                $xml .= '<lastmod>'.e($u['lastmod']).'</lastmod>';
            }
            $xml .= "</url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}

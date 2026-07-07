<?php

namespace App\Support;

/**
 * A pragmatic allow-list sanitizer for rich-text HTML produced by the admin
 * editor. Authors are trusted platform staff, so this guards against stored-XSS
 * from a compromised account rather than untrusted user input: it drops
 * <script>/<style> blocks, on* event-handler attributes, and javascript: URLs,
 * and strips any tag outside the allow-list.
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = '<p><br><strong><b><em><i><u><s><a><ul><ol><li><blockquote><h1><h2><h3><h4><pre><code><img><hr><figure><figcaption>';

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Remove whole <script>/<style> blocks (including content).
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html) ?? $html;

        // Strip everything outside the allow-list.
        $html = strip_tags($html, self::ALLOWED_TAGS);

        // Drop inline event handlers: on…="…" / on…='…' / on…=value.
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;

        // Neutralize javascript: (and vbscript:) URLs in href/src.
        $html = preg_replace(
            '/\b(href|src)\s*=\s*("|\')\s*(javascript|vbscript):[^"\']*("|\')/i',
            '$1=$2#$4',
            $html
        ) ?? $html;

        return trim($html);
    }
}

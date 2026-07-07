<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Str;

/**
 * Post-processes sanitized blog HTML for the public reader: adds stable `id`
 * anchors to h2/h3 headings and extracts a table of contents from them.
 */
class BlogContent
{
    /**
     * @return array{html: string, toc: list<array{id: string, text: string, level: int}>}
     */
    public static function withToc(?string $html): array
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return ['html' => '', 'toc' => []];
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8"?><div id="__wrap">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        $wrapList = $xpath->query('//div[@id="__wrap"]');
        $wrap = $wrapList !== false ? $wrapList->item(0) : null;

        if (! $wrap instanceof \DOMElement) {
            return ['html' => $html, 'toc' => []];
        }

        /** @var list<array{id: string, text: string, level: int}> $toc */
        $toc = [];
        $used = [];

        $headings = $xpath->query('.//h2 | .//h3', $wrap);

        foreach ($headings !== false ? $headings : [] as $node) {
            if (! $node instanceof \DOMElement) {
                continue;
            }
            $text = trim($node->textContent);
            if ($text === '') {
                continue;
            }

            $base = Str::slug($text) ?: 'section';
            $slug = $base;
            $n = 2;
            while (isset($used[$slug])) {
                $slug = $base.'-'.$n;
                $n++;
            }
            $used[$slug] = true;

            $node->setAttribute('id', $slug);
            $toc[] = [
                'id' => $slug,
                'text' => $text,
                'level' => (int) substr($node->nodeName, 1),
            ];
        }

        $out = '';
        foreach (iterator_to_array($wrap->childNodes) as $child) {
            $out .= $dom->saveHTML($child);
        }

        return ['html' => $out, 'toc' => $toc];
    }
}

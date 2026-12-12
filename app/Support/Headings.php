<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;

/**
 * Prepares rendered article HTML for reading and search engines:
 *  - the page title is the only <h1>, so headings in the body move down one level (h1 → h2 …);
 *  - every h2/h3 gets a stable id, and a table of contents is built from them;
 *  - images load lazily.
 */
class Headings
{
    /** Ids the layout already uses. */
    protected const RESERVED = ['main', 'main-content', 'content', 'app', 'toc'];

    /**
     * @return array{html: string, toc: array<int, array{id: string, text: string, level: int}>}
     */
    public static function process(string $html): array
    {
        if (trim($html) === '') {
            return ['html' => '', 'toc' => []];
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        $root = $xpath->query('//div[@id="__root"]')->item(0);
        if (! $root instanceof DOMElement) {
            return ['html' => $html, 'toc' => []];
        }

        // Demote: an <h1> in the body would compete with the title.
        if ($xpath->query('.//h1', $root)->length > 0) {
            foreach (['h5', 'h4', 'h3', 'h2', 'h1'] as $tag) {
                foreach (iterator_to_array($xpath->query('.//'.$tag, $root)) as $node) {
                    static::rename($node, 'h'.min(6, (int) $tag[1] + 1));
                }
            }
        }

        $used = [];
        foreach ($xpath->query('.//*[@id]', $root) as $node) {
            if ($node !== $root) {
                $used[$node->getAttribute('id')] = true;
            }
        }

        $toc = [];
        foreach ($xpath->query('.//h2 | .//h3', $root) as $heading) {
            $text = trim(preg_replace('/\s+/u', ' ', $heading->textContent));
            if ($text === '') {
                continue;
            }
            $id = $heading->getAttribute('id');
            if ($id === '') {
                $id = static::uniqueId($text, $used);
                $heading->setAttribute('id', $id);
            }
            $toc[] = ['id' => $id, 'text' => $text, 'level' => (int) $heading->nodeName[1]];
        }

        foreach ($xpath->query('.//img', $root) as $img) {
            if (! $img->hasAttribute('loading')) {
                $img->setAttribute('loading', 'lazy');
            }
            $img->setAttribute('decoding', 'async');
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return ['html' => $out, 'toc' => $toc];
    }

    protected static function uniqueId(string $text, array &$used): string
    {
        $base = Str::slug(Str::limit($text, 60, ''), '-', 'tr') ?: 'section';
        if (in_array($base, self::RESERVED, true) || is_numeric($base[0])) {
            $base = 'section-'.$base;
        }

        $id = $base;
        for ($i = 2; isset($used[$id]); $i++) {
            $id = $base.'-'.$i;
        }
        $used[$id] = true;

        return $id;
    }

    protected static function rename(DOMElement $node, string $tag): void
    {
        $new = $node->ownerDocument->createElement($tag);
        foreach (iterator_to_array($node->attributes) as $attr) {
            $new->setAttribute($attr->nodeName, $attr->nodeValue);
        }
        while ($node->firstChild) {
            $new->appendChild($node->firstChild);
        }
        $node->parentNode->replaceChild($new, $node);
    }
}

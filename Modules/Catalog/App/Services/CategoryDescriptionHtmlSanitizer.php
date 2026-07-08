<?php

namespace Modules\Catalog\App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Normalizes category description HTML from the admin editor: removes empty <p> blocks,
 * keeps meaningful content and media. Output uses lowercase tags via DOM save.
 */
class CategoryDescriptionHtmlSanitizer
{
    private const WRAPPER_ID = 'catalog-desc-sanitize-root';

    /**
     * @param  mixed  $html  Raw HTML string from request
     */
    public static function sanitize(mixed $html): string
    {
        if (! is_string($html)) {
            return '';
        }
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<?xml encoding="UTF-8"><html><body><div id="'.self::WRAPPER_ID.'">'.$html.'</div></body></html>';
            if (! @$dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD)) {
                libxml_clear_errors();

                return self::fallbackTrim($html);
            }
            $root = $dom->getElementById(self::WRAPPER_ID);
            if (! $root) {
                libxml_clear_errors();

                return self::fallbackTrim($html);
            }

            self::removeEmptyParagraphs($dom, $root);
            $out = self::serializeRootChildren($dom, $root);
            libxml_clear_errors();

            return ProductDescriptionHtmlUrlService::normalizeForStorage(trim($out)) ?? '';
        } finally {
            libxml_use_internal_errors($previous);
        }
    }

    protected static function fallbackTrim(string $html): string
    {
        return ProductDescriptionHtmlUrlService::normalizeForStorage(trim($html)) ?? '';
    }

    protected static function removeEmptyParagraphs(DOMDocument $dom, \DOMNode $root): void
    {
        for ($pass = 0; $pass < 20; $pass++) {
            $xpath = new DOMXPath($dom);
            $nodes = $xpath->query('.//p', $root);
            if ($nodes === false || $nodes->length === 0) {
                break;
            }
            $removed = false;
            /** @var \DOMNodeList $nodes */
            $list = [];
            foreach ($nodes as $n) {
                $list[] = $n;
            }
            foreach ($list as $p) {
                if (! $p instanceof DOMElement || strtolower($p->nodeName) !== 'p') {
                    continue;
                }
                if (! self::isEffectivelyEmptyParagraph($p)) {
                    continue;
                }
                if ($p->parentNode) {
                    $p->parentNode->removeChild($p);
                    $removed = true;
                }
            }
            if (! $removed) {
                break;
            }
        }
    }

    protected static function isEffectivelyEmptyParagraph(DOMElement $p): bool
    {
        $xpath = new DOMXPath($p->ownerDocument);
        foreach (['img', 'iframe', 'video', 'audio', 'svg', 'picture', 'object', 'embed'] as $tag) {
            $found = $xpath->query('.//'.$tag, $p);
            if ($found !== false && $found->length > 0) {
                return false;
            }
        }

        $text = $p->textContent ?? '';
        $text = str_replace("\xc2\xa0", ' ', $text);
        $text = preg_replace('/\s+/u', '', $text) ?? '';
        if ($text !== '') {
            return false;
        }

        foreach ($p->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $chunk = str_replace("\xc2\xa0", ' ', $child->textContent ?? '');
                if (trim($chunk) !== '') {
                    return false;
                }
            } elseif ($child->nodeType === XML_ELEMENT_NODE) {
                $name = strtolower($child->nodeName);
                if ($name !== 'br') {
                    return false;
                }
            }
        }

        return true;
    }

    protected static function serializeRootChildren(DOMDocument $dom, \DOMElement $root): string
    {
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return $out;
    }
}

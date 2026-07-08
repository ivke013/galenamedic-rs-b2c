<?php

namespace Modules\Catalog\App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Modules\Catalog\App\Models\Product;

/**
 * Replace a single editable HTML block inside product description fields.
 */
final class ProductContentBlockService
{
    /** @var list<string> */
    public const BLOCK_TAGS = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'figcaption', 'ul', 'ol', 'table'];

    /**
     * @return array{field: string, html: string}
     */
    public function updateBlock(Product $product, string $field, int $blockIndex, string $blockHtml): array
    {
        if (! in_array($field, ['description', 'short_description'], true)) {
            throw new \InvalidArgumentException('Invalid content field.');
        }

        $current = $field === 'description'
            ? (string) ($product->description ?? '')
            : (string) ($product->short_description ?? '');

        $updated = $this->replaceBlockAtIndex($current, $blockIndex, $this->sanitizeBlockHtml($blockHtml));
        $updated = ProductDescriptionHtmlUrlService::normalizeForStorage($updated) ?? '';

        if ($field === 'description') {
            $product->description = $updated;
        } else {
            $product->short_description = $updated;
        }
        $product->save();

        return [
            'field' => $field,
            'html' => ProductDescriptionHtmlUrlService::resolveForDisplay($updated) ?? $updated,
        ];
    }

    /**
     * @return list<DOMElement>
     */
    public function collectBlockElements(DOMDocument $dom): array
    {
        $xpath = new DOMXPath($dom);
        $expressions = array_map(
            fn (string $tag) => '//'.$tag.'[not(ancestor::*[self::script or self::style])]',
            self::BLOCK_TAGS
        );
        $query = implode(' | ', $expressions);
        $nodes = $xpath->query($query);

        if ($nodes === false) {
            return [];
        }

        $blocks = [];
        foreach ($nodes as $node) {
            if ($node instanceof DOMElement) {
                $blocks[] = $node;
            }
        }

        return $blocks;
    }

    public function replaceBlockInHtml(string $html, int $blockIndex, string $newBlockHtml): string
    {
        return $this->replaceBlockAtIndex($html, $blockIndex, $this->sanitizeBlockHtml($newBlockHtml));
    }

    public function replaceBlockAtIndex(string $html, int $blockIndex, string $newBlockHtml): string
    {
        if ($blockIndex < 0) {
            throw new \InvalidArgumentException('Block index must be non-negative.');
        }

        $dom = $this->loadHtmlDocument($html);
        $blocks = $this->collectBlockElements($dom);

        if (! isset($blocks[$blockIndex])) {
            throw new \OutOfRangeException('Content block not found at index '.$blockIndex);
        }

        $target = $blocks[$blockIndex];
        $replacement = $this->parseFragment($newBlockHtml);
        if ($replacement === null) {
            throw new \InvalidArgumentException('Invalid block HTML.');
        }

        $parent = $target->parentNode;
        if (! $parent) {
            throw new \RuntimeException('Block has no parent node.');
        }

        $imported = $dom->importNode($replacement, true);
        $parent->replaceChild($imported, $target);

        return $this->extractRootInnerHtml($dom);
    }

    private function loadHtmlDocument(string $html): DOMDocument
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="sf-content-root">'.($html !== '' ? $html : '<p></p>').'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();

        return $dom;
    }

    private function parseFragment(string $html): ?DOMElement
    {
        $trimmed = trim($html);
        if ($trimmed === '') {
            return null;
        }

        $dom = $this->loadHtmlDocument($trimmed);
        $root = $dom->getElementById('sf-content-root');
        if (! $root || ! $root->firstChild) {
            return null;
        }

        $first = $root->firstChild;
        if ($first instanceof DOMElement) {
            return $first;
        }

        return null;
    }

    private function extractRootInnerHtml(DOMDocument $dom): string
    {
        $root = $dom->getElementById('sf-content-root');
        if (! $root) {
            return '';
        }

        $inner = '';
        foreach ($root->childNodes as $child) {
            $inner .= $dom->saveHTML($child);
        }

        return $inner;
    }

    private function sanitizeBlockHtml(string $html): string
    {
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
        $html = preg_replace('/\son\w+\s*=\s*(["\']).*?\1/i', '', $html) ?? $html;
        $html = preg_replace('/\sjavascript\s*:/i', '', $html) ?? $html;

        return trim($html);
    }
}

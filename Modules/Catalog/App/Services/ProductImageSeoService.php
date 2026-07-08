<?php

namespace Modules\Catalog\App\Services;

use DOMDocument;
use DOMXPath;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\ProductDescriptionHtmlUrlService;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Audit and update SEO metadata for product gallery and description images.
 */
final class ProductImageSeoService
{
    private const COLLECTION = ProductImageService::COLLECTION;

    /** @var array<string, mixed> */
    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? config('catalog.image_seo', []);
    }

    /**
     * @return array{score: int, total: int, ok_count: int, issues: list<array<string, mixed>>, images: list<array<string, mixed>>}
     */
    public function audit(Product $product): array
    {
        $issues = [];
        $productName = trim((string) ($product->getName() ?? ''));

        foreach ($product->getGalleryImages() as $media) {
            $issues = array_merge($issues, $this->auditGalleryMedia($product, $media, $productName));
        }

        foreach (['short_description', 'description'] as $field) {
            $html = $field === 'short_description'
                ? $product->getShortDescription()
                : $product->getDescription();
            $issues = array_merge($issues, $this->auditContentHtml($html, $field, $productName));
        }

        $errorKeys = collect($issues)
            ->where('severity', 'error')
            ->map(fn ($i) => ($i['type'] ?? '').':'.($i['media_id'] ?? $i['src'] ?? $i['img_index'] ?? ''))
            ->unique();
        $total = $this->countAuditableImages($product);
        $okCount = max(0, $total - $errorKeys->count());
        $score = $total > 0 ? (int) round(($okCount / $total) * 100) : 100;

        return [
            'score' => $score,
            'total' => $total,
            'ok_count' => $okCount,
            'issues' => $issues,
            'images' => $this->buildEditableImageList($product, $issues),
        ];
    }

    /**
     * All gallery + content images for admin editing (with or without SEO issues).
     *
     * @param  list<array<string, mixed>>  $issues
     * @return list<array<string, mixed>>
     */
    private function buildEditableImageList(Product $product, array $issues): array
    {
        $issueMap = [];
        foreach ($this->groupIssuesForEditableList($issues) as $group) {
            $issueMap[$group['key']] = $group;
        }

        $rows = [];
        $productName = trim((string) ($product->getName() ?? ''));

        foreach ($product->getGalleryImages() as $media) {
            $key = 'gallery:'.(int) $media->id;
            $alt = trim((string) $media->getCustomProperty('alt', ''));
            $title = trim((string) $media->getCustomProperty('title', ''));
            $row = [
                'key' => $key,
                'type' => 'gallery',
                'media_id' => (int) $media->id,
                'field' => null,
                'src' => $media->getUrl(),
                'thumbnail' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                'current_alt' => $alt,
                'current_title' => $title,
                'suggested_alt' => $this->suggestAlt($product, $media),
                'messages' => [],
                'severities' => [],
                'status' => 'ok',
            ];
            if (isset($issueMap[$key])) {
                $row['messages'] = $issueMap[$key]['messages'];
                $row['severities'] = $issueMap[$key]['severities'];
                $row['status'] = 'issue';
            }
            $rows[] = $row;
        }

        foreach (['short_description', 'description'] as $field) {
            $html = $field === 'short_description'
                ? $product->getShortDescription()
                : $product->getDescription();
            $index = 0;
            foreach ($this->parseImgNodes($html) as $node) {
                $index++;
                $src = $this->normalizeSrc($node['src']);
                $key = 'content:'.$field.':'.$src;
                $row = [
                    'key' => $key,
                    'type' => 'content',
                    'media_id' => null,
                    'field' => $field,
                    'src' => $src,
                    'thumbnail' => null,
                    'current_alt' => trim((string) ($node['alt'] ?? '')),
                    'current_title' => trim((string) ($node['title'] ?? '')),
                    'suggested_alt' => $productName !== '' ? $productName.' — '.$index : '',
                    'messages' => [],
                    'severities' => [],
                    'status' => 'ok',
                ];
                if (isset($issueMap[$key])) {
                    $row['messages'] = $issueMap[$key]['messages'];
                    $row['severities'] = $issueMap[$key]['severities'];
                    $row['status'] = 'issue';
                }
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $issues
     * @return list<array{key: string, messages: list<string>, severities: list<string>}>
     */
    private function groupIssuesForEditableList(array $issues): array
    {
        $map = [];
        foreach ($issues as $issue) {
            $key = $issue['type'] === 'gallery'
                ? 'gallery:'.(int) ($issue['media_id'] ?? 0)
                : 'content:'.($issue['field'] ?? '').':'.$this->normalizeSrc((string) ($issue['src'] ?? ''));
            if (! isset($map[$key])) {
                $map[$key] = ['key' => $key, 'messages' => [], 'severities' => []];
            }
            $map[$key]['messages'][] = (string) ($issue['message'] ?? '');
            $map[$key]['severities'][] = (string) ($issue['severity'] ?? 'info');
        }

        return array_values($map);
    }

    /**
     * @param  array{gallery?: list<array{media_id?: int, alt?: string, title?: string}>, content?: list<array{field?: string, src?: string, alt?: string, title?: string}>}  $payload
     * @return array{score: int, total: int, ok_count: int, issues: list<array<string, mixed>>}
     */
    public function apply(Product $product, array $payload): array
    {
        foreach ($payload['gallery'] ?? [] as $item) {
            $mediaId = (int) ($item['media_id'] ?? 0);
            if ($mediaId <= 0) {
                continue;
            }
            $media = $product->getMedia(self::COLLECTION)->firstWhere('id', $mediaId);
            if (! $media) {
                continue;
            }
            $custom = $media->custom_properties ?? [];
            if (array_key_exists('alt', $item)) {
                $custom['alt'] = trim((string) $item['alt']);
            }
            if (array_key_exists('title', $item)) {
                $custom['title'] = trim((string) $item['title']);
            }
            $media->custom_properties = $custom;
            $media->save();
        }

        $description = $product->description;
        $shortDescription = $product->short_description;

        foreach ($payload['content'] ?? [] as $item) {
            $field = (string) ($item['field'] ?? '');
            $src = $this->normalizeSrc((string) ($item['src'] ?? ''));
            if ($src === '' || ! in_array($field, ['description', 'short_description'], true)) {
                continue;
            }
            $alt = array_key_exists('alt', $item) ? trim((string) $item['alt']) : null;
            $title = array_key_exists('title', $item) ? trim((string) $item['title']) : null;

            if ($field === 'description') {
                $description = $this->updateImgAttributesInHtml($description, $src, $alt, $title);
            } else {
                $shortDescription = $this->updateImgAttributesInHtml($shortDescription, $src, $alt, $title);
            }
        }

        if ($description !== $product->description) {
            $product->description = ProductDescriptionHtmlUrlService::normalizeForStorage($description);
        }
        if ($shortDescription !== $product->short_description) {
            $product->short_description = ProductDescriptionHtmlUrlService::normalizeForStorage($shortDescription);
        }
        if ($product->isDirty(['description', 'short_description'])) {
            $product->save();
        }

        return $this->audit($product->fresh());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function auditGalleryMedia(Product $product, Media $media, string $productName): array
    {
        $issues = [];
        $alt = trim((string) $media->getCustomProperty('alt', ''));
        $title = trim((string) $media->getCustomProperty('title', ''));
        $base = [
            'type' => 'gallery',
            'media_id' => (int) $media->id,
            'src' => $media->getUrl(),
            'thumbnail' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
            'is_primary' => (bool) $media->getCustomProperty('is_primary'),
            'current_alt' => $alt,
            'current_title' => $title,
            'suggested_alt' => $this->suggestAlt($product, $media),
        ];

        if ($alt === '') {
            $issues[] = array_merge($base, [
                'severity' => 'error',
                'code' => 'missing_alt',
                'message' => __('catalog::catalog.image_seo_missing_alt'),
            ]);
        } elseif ($this->isGenericAlt($alt, $productName)) {
            $issues[] = array_merge($base, [
                'severity' => 'warning',
                'code' => 'generic_alt',
                'message' => __('catalog::catalog.image_seo_generic_alt'),
            ]);
        } elseif (mb_strlen($alt) < (int) ($this->config['alt_min'] ?? 10)) {
            $issues[] = array_merge($base, [
                'severity' => 'warning',
                'code' => 'alt_too_short',
                'message' => __('catalog::catalog.image_seo_alt_too_short'),
            ]);
        } elseif (mb_strlen($alt) > (int) ($this->config['alt_max'] ?? 125)) {
            $issues[] = array_merge($base, [
                'severity' => 'warning',
                'code' => 'alt_too_long',
                'message' => __('catalog::catalog.image_seo_alt_too_long'),
            ]);
        }

        if ($title === '') {
            $issues[] = array_merge($base, [
                'severity' => 'info',
                'code' => 'missing_title',
                'message' => __('catalog::catalog.image_seo_missing_title'),
            ]);
        }

        return $issues;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function auditContentHtml(?string $html, string $field, string $productName): array
    {
        if ($html === null || trim($html) === '') {
            return [];
        }

        $issues = [];
        $index = 0;

        foreach ($this->parseImgNodes($html) as $node) {
            $index++;
            $src = $this->normalizeSrc($node['src']);
            $alt = trim((string) ($node['alt'] ?? ''));
            $title = trim((string) ($node['title'] ?? ''));
            $base = [
                'type' => 'content',
                'field' => $field,
                'img_index' => $index,
                'src' => $src,
                'current_alt' => $alt,
                'current_title' => $title,
                'suggested_alt' => $productName !== '' ? $productName.' — '.$index : '',
            ];

            if ($alt === '') {
                $issues[] = array_merge($base, [
                    'severity' => 'error',
                    'code' => 'missing_alt',
                    'message' => __('catalog::catalog.image_seo_content_missing_alt'),
                ]);
            } elseif ($this->isGenericAlt($alt, $productName)) {
                $issues[] = array_merge($base, [
                    'severity' => 'warning',
                    'code' => 'generic_alt',
                    'message' => __('catalog::catalog.image_seo_generic_alt'),
                ]);
            }

            if ($title === '') {
                $issues[] = array_merge($base, [
                    'severity' => 'info',
                    'code' => 'missing_title',
                    'message' => __('catalog::catalog.image_seo_missing_title'),
                ]);
            }
        }

        return $issues;
    }

    private function countAuditableImages(Product $product): int
    {
        $galleryCount = $product->getGalleryImages()->count();
        $contentCount = 0;
        foreach (['short_description', 'description'] as $field) {
            $html = $field === 'short_description'
                ? $product->getShortDescription()
                : $product->getDescription();
            $contentCount += count($this->parseImgNodes($html ?? ''));
        }

        return $galleryCount + $contentCount;
    }

    private function suggestAlt(Product $product, Media $media): string
    {
        $name = trim((string) ($product->getName() ?? ''));
        $file = pathinfo((string) $media->file_name, PATHINFO_FILENAME);
        $file = str_replace(['-', '_'], ' ', $file);

        if ($name !== '' && $file !== '') {
            return $name.' — '.$file;
        }

        return $name !== '' ? $name : $file;
    }

    private function isGenericAlt(string $alt, string $productName): bool
    {
        $normalized = mb_strtolower(trim($alt));
        if ($normalized === '') {
            return false;
        }

        if (($this->config['generic_alt_equals_product_name'] ?? true)
            && $productName !== ''
            && mb_strtolower(trim($productName)) === $normalized) {
            return true;
        }

        foreach ($this->config['forbid_generic'] ?? [] as $word) {
            if ($normalized === mb_strtolower(trim((string) $word))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{src: string, alt: string, title: string}>
     */
    private function parseImgNodes(?string $html): array
    {
        if ($html === null || trim($html) === '') {
            return [];
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="seo-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//img');
        if ($nodes === false) {
            return [];
        }

        $result = [];
        foreach ($nodes as $img) {
            $result[] = [
                'src' => (string) $img->getAttribute('src'),
                'alt' => (string) $img->getAttribute('alt'),
                'title' => (string) $img->getAttribute('title'),
            ];
        }

        return $result;
    }

    private function updateImgAttributesInHtml(?string $html, string $targetSrc, ?string $alt, ?string $title): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        $targetSrc = $this->normalizeSrc($targetSrc);
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="seo-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//img');
        if ($nodes === false) {
            return $html;
        }

        $updated = false;
        foreach ($nodes as $img) {
            if ($this->normalizeSrc((string) $img->getAttribute('src')) !== $targetSrc) {
                continue;
            }
            if ($alt !== null) {
                $img->setAttribute('alt', $alt);
            }
            if ($title !== null) {
                if ($title === '') {
                    $img->removeAttribute('title');
                } else {
                    $img->setAttribute('title', $title);
                }
            }
            $updated = true;
            break;
        }

        if (! $updated) {
            return $html;
        }

        $root = $dom->getElementById('seo-root');
        if (! $root) {
            return $html;
        }

        $inner = '';
        foreach ($root->childNodes as $child) {
            $inner .= $dom->saveHTML($child);
        }

        return $inner;
    }

    private function normalizeSrc(string $src): string
    {
        $src = trim($src);
        if ($src === '') {
            return '';
        }

        if (str_starts_with($src, 'http://') || str_starts_with($src, 'https://')) {
            $path = parse_url($src, PHP_URL_PATH);
            $src = is_string($path) ? $path : $src;
        }

        $storagePos = strpos($src, '/storage/');
        if ($storagePos !== false) {
            $src = substr($src, $storagePos);
        }

        return $src !== '' && $src[0] !== '/' ? '/'.$src : $src;
    }
}

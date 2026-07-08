<?php

namespace Modules\Catalog\App\Services;

use Modules\Catalog\App\Models\Product;

/**
 * Lightweight SEO summary for product cards (category listing, admin-only).
 */
final class ProductSeoSummaryService
{
    public const META_TITLE_MIN = 25;

    public const META_TITLE_MAX = 60;

    public const META_DESCRIPTION_MIN = 70;

    public const META_DESCRIPTION_MAX = 160;

    public function __construct(
        private readonly ProductImageSeoService $imageSeoService,
    ) {}

    /**
     * @param  iterable<int, Product>  $products
     */
    public function appendSummaries(iterable $products): void
    {
        foreach ($products as $product) {
            if ($product instanceof Product) {
                $product->seo_card_summary = $this->summarize($product);
            }
        }
    }

    /**
     * @return array{
     *     status: string,
     *     issue_count: int,
     *     flags: list<string>,
     *     labels: list<string>,
     *     image_score: int|null
     * }
     */
    public function summarize(Product $product): array
    {
        $flags = [];
        $labels = [];
        $hasError = false;

        foreach ($this->metaFlags($product) as $flag => $label) {
            $flags[] = $flag;
            $labels[] = $label;
            if (str_starts_with($flag, 'meta_') && ! str_contains($flag, 'duplicate')) {
                $hasError = true;
            }
        }

        $imageAudit = $this->imageSeoService->audit($product);
        $imageScore = (int) ($imageAudit['score'] ?? 100);

        $errorCodes = [];
        $warningCodes = [];
        foreach ($imageAudit['issues'] ?? [] as $issue) {
            $code = (string) ($issue['code'] ?? '');
            $severity = (string) ($issue['severity'] ?? '');
            if ($severity === 'error') {
                $errorCodes[$code] = ($errorCodes[$code] ?? 0) + 1;
            } elseif ($severity === 'warning') {
                $warningCodes[$code] = ($warningCodes[$code] ?? 0) + 1;
            }
        }

        if (isset($errorCodes['missing_alt'])) {
            $count = $errorCodes['missing_alt'];
            $flags[] = 'image_missing_alt';
            $labels[] = $count > 1
                ? __('catalog::catalog.seo_card_images_missing_alt', ['count' => $count])
                : __('catalog::catalog.seo_card_image_missing_alt');
            $hasError = true;
        }

        if (isset($warningCodes['generic_alt'])) {
            $flags[] = 'image_generic_alt';
            $labels[] = __('catalog::catalog.seo_card_image_generic_alt');
        }

        if (isset($warningCodes['alt_too_short']) || isset($warningCodes['alt_too_long'])) {
            $flags[] = 'image_alt_length';
            $labels[] = __('catalog::catalog.seo_card_image_alt_length');
        }

        $missingTitleCount = 0;
        foreach ($imageAudit['issues'] ?? [] as $issue) {
            if (($issue['code'] ?? '') === 'missing_title') {
                $missingTitleCount++;
            }
        }
        if ($missingTitleCount > 0) {
            $flags[] = 'image_missing_title';
            $labels[] = $missingTitleCount > 1
                ? __('catalog::catalog.seo_card_images_missing_title', ['count' => $missingTitleCount])
                : __('catalog::catalog.seo_card_image_missing_title');
        }

        if ($imageScore < 100 && ! $hasError) {
            $flags[] = 'image_seo_incomplete';
            $labels[] = __('catalog::catalog.seo_card_image_score', ['score' => $imageScore]);
        }

        $status = 'ok';
        if ($hasError) {
            $status = 'error';
        } elseif ($flags !== []) {
            $status = 'warning';
        }

        return [
            'status' => $status,
            'issue_count' => count($labels),
            'flags' => $flags,
            'labels' => $labels,
            'image_score' => $imageScore,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function metaFlags(Product $product): array
    {
        $flags = [];
        $metaTitle = trim((string) ($product->meta_title ?? ''));
        $metaDesc = trim((string) ($product->meta_description ?? ''));
        $titleLen = mb_strlen($metaTitle);
        $descLen = mb_strlen($metaDesc);

        if ($metaTitle === '') {
            $flags['meta_missing_title'] = __('catalog::catalog.seo_card_meta_title_missing');
        } elseif ($titleLen < self::META_TITLE_MIN) {
            $flags['meta_title_too_short'] = __('catalog::catalog.seo_card_meta_title_too_short', ['min' => self::META_TITLE_MIN]);
        } elseif ($titleLen > self::META_TITLE_MAX) {
            $flags['meta_title_too_long'] = __('catalog::catalog.seo_card_meta_title_too_long', ['max' => self::META_TITLE_MAX]);
        }

        if ($metaDesc === '') {
            $flags['meta_missing_description'] = __('catalog::catalog.seo_card_meta_description_missing');
        } elseif ($descLen < self::META_DESCRIPTION_MIN) {
            $flags['meta_description_too_short'] = __('catalog::catalog.seo_card_meta_description_too_short', ['min' => self::META_DESCRIPTION_MIN]);
        } elseif ($descLen > self::META_DESCRIPTION_MAX) {
            $flags['meta_description_too_long'] = __('catalog::catalog.seo_card_meta_description_too_long', ['max' => self::META_DESCRIPTION_MAX]);
        }

        return $flags;
    }
}

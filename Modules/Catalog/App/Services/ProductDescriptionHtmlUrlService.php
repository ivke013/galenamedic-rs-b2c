<?php

namespace Modules\Catalog\App\Services;

/**
 * Keeps embedded media in product/category HTML portable across environments
 * by storing /storage/... paths and fixing legacy absolute localhost URLs on display.
 */
class ProductDescriptionHtmlUrlService
{
    /**
     * Convert a media URL to a site-root relative path (/storage/...).
     * External URLs (no /storage/ segment) are returned unchanged.
     */
    public static function toStorageRelativeUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($url === '') {
            return $url;
        }

        if (str_starts_with($url, '/storage/')) {
            return $url;
        }

        if (str_starts_with($url, 'storage/')) {
            return '/'.$url;
        }

        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return $url;
        }

        $storagePos = strpos($path, '/storage/');
        if ($storagePos === false) {
            return $url;
        }

        return substr($path, $storagePos);
    }

    /**
     * Normalize img src in HTML before saving to the database.
     */
    public static function normalizeForStorage(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }

        return self::rewriteImgSrcAttributes($html, static function (string $src): string {
            return self::toStorageRelativeUrl($src) ?? $src;
        });
    }

    /**
     * Fix img src when rendering HTML (legacy absolute localhost/production hosts → relative).
     */
    public static function resolveForDisplay(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }

        return self::rewriteImgSrcAttributes($html, static function (string $src): string {
            $relative = self::toStorageRelativeUrl($src);

            return $relative ?? $src;
        });
    }

    /**
     * @param  callable(string): string  $transform
     */
    private static function rewriteImgSrcAttributes(string $html, callable $transform): string
    {
        return (string) preg_replace_callback(
            '/<img\b([^>]*?)\s+src\s*=\s*(["\'])([^"\']*)\2([^>]*)>/iu',
            static function (array $matches) use ($transform): string {
                $before = $matches[1];
                $quote = $matches[2];
                $src = $matches[3];
                $after = $matches[4];
                $newSrc = $transform($src);

                $escaped = htmlspecialchars($newSrc, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

                return '<img'.$before.' src='.$quote.$escaped.$quote.$after.'>';
            },
            $html
        );
    }
}

<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\Response;

/**
 * Serves theme assets from the themes directory when not present in public.
 * Allows storefront themes (e.g. storefront-galena-medic) to load CSS/JS without symlinks.
 */
class ThemeAssetController extends Controller
{
    public function serve(string $path): Response
    {
        $path = str_replace(['..', '\\'], ['', '/'], $path);
        $publicPath = public_path('storefront/'.$path);
        $themesPath = base_path('themes/storefront/'.$path);

        $cacheHeaders = ['Cache-Control' => 'public, max-age=3600'];
        if (is_file($publicPath)) {
            return response()->file($publicPath, $cacheHeaders);
        }
        if (is_file($themesPath)) {
            $mime = $this->mimeType($themesPath);
            // Serve SVG (and other inline images) as body with explicit headers so browser displays them reliably
            if (str_starts_with($mime, 'image/')) {
                $content = file_get_contents($themesPath);
                $contentType = $mime === 'image/svg+xml' ? 'image/svg+xml; charset=utf-8' : $mime;

                return response($content, 200, [
                    'Content-Type' => $contentType,
                    'Content-Disposition' => 'inline',
                    'Cache-Control' => 'public, max-age=3600',
                ]);
            }

            return response()->file($themesPath, [
                'Content-Type' => $mime,
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        abort(404);
    }

    private function mimeType(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'css' => 'text/css',
            'js' => 'application/javascript',
            'json' => 'application/json',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'eot' => 'application/vnd.ms-fontobject',
            default => 'application/octet-stream',
        };
    }
}

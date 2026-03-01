<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Modules\Store\App\Models\Store;

/**
 * Serves dynamic robots.txt for multistore support.
 * Resolves store by request host and outputs appropriate Sitemap lines.
 */
class RobotsController extends Controller
{
    public function index(): Response
    {
        $host = request()->getHost();
        $store = Store::query()
            ->where('is_active', true)
            ->where(function ($q) use ($host) {
                $q->where('domain', $host)->orWhere('domain', 'LIKE', '%' . $host . '%');
            })
            ->first()
            ?? Store::query()->where('is_active', true)->where('is_default', true)->first()
            ?? Store::query()->where('is_active', true)->first();

        $lines = [
            'User-agent: *',
            'Disallow:',
        ];

        if ($store) {
            $baseUrl = rtrim(config('app.url'), '/');
            if ($store->domain ?? null) {
                $baseUrl = (request()->secure() ? 'https://' : 'http://') . trim($store->domain, '/');
            }
            $sitemapUrl = $baseUrl . '/storage/sitemap-' . $store->id . '_index.xml';
            $lines[] = '';
            $lines[] = 'Sitemap: ' . $sitemapUrl;
        }

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class UserSessionService
{
    /**
     * Parse user agent to a short "Browser / OS" string.
     */
    public function parseDeviceInfo(?string $userAgent): string
    {
        if (empty($userAgent)) {
            return '—';
        }

        $browser = $this->parseBrowser($userAgent);
        $os = $this->parseOs($userAgent);

        if ($browser && $os) {
            return $browser . ' / ' . $os;
        }
        if ($browser) {
            return $browser;
        }
        if ($os) {
            return $os;
        }

        return strlen($userAgent) > 50 ? substr($userAgent, 0, 47) . '…' : $userAgent;
    }

    private function parseBrowser(string $ua): ?string
    {
        if (preg_match('/Edg\/([^\s]+)/', $ua, $m)) {
            return 'Edge ' . explode('.', $m[1])[0];
        }
        if (preg_match('/Chrome\/([^\s]+)/', $ua, $m) && ! str_contains($ua, 'Chromium')) {
            return 'Chrome ' . explode('.', $m[1])[0];
        }
        if (preg_match('/Firefox\/([^\s]+)/', $ua, $m)) {
            return 'Firefox ' . explode('.', $m[1])[0];
        }
        if (preg_match('/Safari\//', $ua) && preg_match('/Version\/([^\s]+)/', $ua, $m)) {
            return 'Safari ' . explode('.', $m[1])[0];
        }
        if (preg_match('/Opera|OPR\/([^\s]+)/', $ua, $m)) {
            return 'Opera ' . (isset($m[1]) ? explode('.', $m[1])[0] : '');
        }

        return null;
    }

    private function parseOs(string $ua): ?string
    {
        if (preg_match('/Windows NT 10/', $ua)) {
            return 'Windows';
        }
        if (preg_match('/Windows NT 11/', $ua)) {
            return 'Windows 11';
        }
        if (preg_match('/Windows/', $ua)) {
            return 'Windows';
        }
        if (preg_match('/Mac OS X ([^\)]+)/', $ua, $m)) {
            return 'macOS';
        }
        if (preg_match('/Macintosh/', $ua)) {
            return 'macOS';
        }
        if (preg_match('/Linux/', $ua) && ! preg_match('/Android/', $ua)) {
            return 'Linux';
        }
        if (preg_match('/Android ([^\s;]+)/', $ua, $m)) {
            return 'Android ' . explode('.', $m[1])[0];
        }
        if (preg_match('/iPhone|iPad/', $ua)) {
            return 'iOS';
        }

        return null;
    }

    /**
     * Mask IP for display. Localhost 127.0.0.xxx is OK; for production last octet is masked (e.g. 192.168.1.xxx).
     */
    public function maskIp(?string $ip): string
    {
        if (empty($ip)) {
            return '—';
        }
        $parts = explode('.', $ip);
        if (count($parts) === 4) {
            $parts[3] = 'xxx';
            return implode('.', $parts);
        }
        // IPv6: show first two groups and ... or last part
        if (str_contains($ip, ':')) {
            $segments = explode(':', $ip);
            if (count($segments) > 2) {
                return $segments[0] . ':' . $segments[1] . ':…:' . (end($segments) ?: 'xxx');
            }
        }
        return '—';
    }

    /**
     * Get city/country from IP (ip-api.com, free, 45 req/min).
     */
    public function getLocationFromIp(?string $ip): ?array
    {
        if (empty($ip) || $ip === '127.0.0.1' || $ip === '::1') {
            return null;
        }

        try {
            $response = Http::timeout(2)->get("http://ip-api.com/json/{$ip}", [
                'fields' => 'city,country',
            ]);
            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['city'], $data['country']) && ($data['city'] ?? '') !== '') {
                    return [
                        'city' => $data['city'],
                        'country' => $data['country'],
                    ];
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        return null;
    }

    /**
     * Invalidate a Laravel session by id (delete session file for file driver).
     */
    public function invalidateSessionById(string $sessionId): bool
    {
        if (empty($sessionId)) {
            return false;
        }
        $path = config('session.files', storage_path('framework/sessions'));
        $file = $path . '/' . $sessionId;
        if (File::exists($file) && File::isFile($file)) {
            return File::delete($file);
        }
        return false;
    }
}

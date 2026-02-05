<?php

namespace App\Http\Middleware;

use Modules\UserManager\App\Models\UserSession;
use App\Services\UserSessionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackUserSession
{
    public function __construct(
        protected UserSessionService $sessionService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (Auth::check() && $request->session()) {
            $sessionId = $request->session()->getId();
            if (! empty($sessionId)) {
                $user = Auth::user();
                $existing = UserSession::where('user_id', $user->id)
                    ->where('session_id', $sessionId)
                    ->first();

                if ($existing) {
                    $existing->update(['last_activity' => now()]);
                } else {
                    $ip = $request->ip();
                    $userAgent = $request->userAgent();
                    $location = $this->sessionService->getLocationFromIp($ip);
                    UserSession::create([
                        'user_id' => $user->id,
                        'session_id' => $sessionId,
                        'ip_address' => $ip,
                        'user_agent' => $userAgent,
                        'device_info' => $this->sessionService->parseDeviceInfo($userAgent),
                        'location_city' => $location['city'] ?? null,
                        'location_country' => $location['country'] ?? null,
                        'last_activity' => now(),
                    ]);
                }
            }
        }

        return $response;
    }
}

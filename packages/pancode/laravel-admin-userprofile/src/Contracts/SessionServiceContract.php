<?php

namespace PanCode\UserProfile\Contracts;

/**
 * Contract for session invalidation and display helpers.
 * Your app's UserSessionService should implement this.
 */
interface SessionServiceContract
{
    /**
     * Invalidate a session by its ID (e.g. remove from session driver).
     */
    public function invalidateSessionById(string $sessionId): void;

    /**
     * Mask IP for display (e.g. 192.168.1.1 -> 192.168.***.***).
     */
    public function maskIp(?string $ip): string;
}

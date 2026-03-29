<?php

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;

class RateLimiterService
{
    private const RATE_LIMIT_MAX = 10;
    private const RATE_LIMIT_WINDOW = 3600; // 1 hour in seconds

    /**
     * Check if the user has exceeded their rate limit.
     */
    public function tooManyAttempts(int $userId, string $tenantId): bool
    {
        $key = $this->getKey($userId, $tenantId);
        return RateLimiter::tooManyAttempts($key, self::RATE_LIMIT_MAX);
    }

    /**
     * Record a hit against the user's rate limit.
     */
    public function hit(int $userId, string $tenantId): void
    {
        $key = $this->getKey($userId, $tenantId);
        RateLimiter::hit($key, self::RATE_LIMIT_WINDOW);
    }

    /**
     * Get the number of seconds until the rate limit resets.
     */
    public function getTimeUntilNextReset(int $userId, string $tenantId): int
    {
        $key = $this->getKey($userId, $tenantId);
        return RateLimiter::availableIn($key);
    }

    /**
     * Clear the rate limit for a user (useful for testing if needed).
     */
    public function clear(int $userId, string $tenantId): void
    {
        RateLimiter::clear($this->getKey($userId, $tenantId));
    }

    private function getKey(int $userId, string $tenantId): string
    {
        return "notif_limit:{$tenantId}:user:{$userId}";
    }
}

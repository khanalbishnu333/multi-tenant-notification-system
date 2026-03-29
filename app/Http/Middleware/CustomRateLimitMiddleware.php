<?php

namespace App\Http\Middleware;

use App\Services\RateLimiterService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomRateLimitMiddleware
{
    public function __construct(
        protected RateLimiterService $rateLimiter
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // If for some reason user is missing in a route that should be authenticated, skip check
        if (!$user) {
            return $next($request);
        }

        if ($this->rateLimiter->tooManyAttempts($user->id, (string) $user->tenant_id)) {
            $retryAfter = $this->rateLimiter->getTimeUntilNextReset($user->id, (string) $user->tenant_id);

            return response()->json([
                'status' => 'error',
                'message' => 'Rate limit exceeded. Max 10 requests per hour.',
                'retry_after' => $retryAfter,
            ], 429, [
                'Retry-After' => $retryAfter,
            ]);
        }

        $this->rateLimiter->hit($user->id, (string) $user->tenant_id);

        return $next($request);
    }
}

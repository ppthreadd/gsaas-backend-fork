<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Carbon;

class TrackTokenUsage
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $this->updateTokenUsage($request);

        return $response;
    }

    protected function updateTokenUsage(Request $request): void
    {
        try {
            $user = $request->user();
            $token = $user?->currentAccessToken();

            if (!$user || !$token) {
                return;
            }

            $currentMeta = is_array($token->meta) ? $token->meta : [];

            $token->forceFill([
                'meta' => array_merge($currentMeta, [
                    'last_used_at' => Carbon::now()->toDateTimeString(),
                    'last_used_ip' => $request->ip(),
                    'usage_count' => ($currentMeta['usage_count'] ?? 0) + 1,
                ]),
            ])->save();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
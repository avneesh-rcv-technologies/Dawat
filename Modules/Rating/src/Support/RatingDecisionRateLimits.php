<?php

namespace Modules\Rating\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class RatingDecisionRateLimits
{
    public static function register(): void
    {
        RateLimiter::for('rating-decisions', static function (Request $request) {
            $user = $request->user('admin') ?? $request->user();
            $actor = $user ? get_class($user).':'.$user->getAuthIdentifier() : 'ip:'.$request->ip();
            $response = static function (Request $request, array $headers) {
                $seconds = max(1, (int) ($headers['Retry-After'] ?? 60));
                $message = "Too many rating decisions. Please wait {$seconds} seconds before trying again.";
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false, 'message' => $message, 'retry_after' => $seconds,
                    ], 429, $headers);
                }

                return redirect()->back()->withErrors(['rating_decision' => $message])->withHeaders($headers);
            };

            return [
                Limit::perMinute(3)->by('rating:'.$actor.':'.$request->route('id'))->response($response),
                Limit::perMinute(30)->by('actor:'.$actor)->response($response),
            ];
        });
    }
}

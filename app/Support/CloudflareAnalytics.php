<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Cloudflare Web Analytics: a cookieless beacon that counts page views, referrers and landing
 * pages. Off unless a token is set, and only ever loaded in production on public pages.
 */
class CloudflareAnalytics
{
    public const BEACON_URL = 'https://static.cloudflareinsights.com/beacon.min.js';

    /** Route names that are never measured, even though some share the public layout. */
    private const EXCLUDED_ROUTES = ['admin.*', 'settings.*', 'dashboard', 'login', 'register', 'password.*', 'verification.*'];

    public static function token(): ?string
    {
        $token = config('services.cloudflare_analytics.token');

        return filled($token) ? (string) $token : null;
    }

    /** Whether the site measures visits at all (so the privacy policy can say so). */
    public static function enabled(): bool
    {
        return self::token() !== null && app()->isProduction();
    }

    public static function shouldLoadOn(Request $request): bool
    {
        return self::enabled() && ! $request->routeIs(...self::EXCLUDED_ROUTES);
    }
}

<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Offline country guess for a visitor IP (2026-12-09). Only Morocco is known: the list in
 * resources/geo/ma-ranges.txt comes from ipdeny.com (aggregated zone files). No IP leaves the server.
 */
class Geo
{
    protected static ?array $ranges = null;

    public static function isMorocco(?string $ip): bool
    {
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        self::$ranges ??= array_values(array_filter(array_map('trim', file(resource_path('geo/ma-ranges.txt')) ?: [])));

        return IpUtils::checkIp($ip, self::$ranges);
    }
}

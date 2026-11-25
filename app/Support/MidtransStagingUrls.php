<?php

namespace App\Support;

use RuntimeException;

class MidtransStagingUrls
{
    public static function notificationOverride(): string
    {
        if (! app()->environment('staging')
            || (bool) config('services.midtrans.production')
            || ! (bool) config('services.midtrans.staging_override_enabled')) {
            throw new RuntimeException('Webhook override staging belum diizinkan.');
        }

        return self::validatedUrl(
            config('services.midtrans.staging_override_url'),
            config('services.midtrans.staging_override_host'),
            config('services.midtrans.staging_override_path'),
            '/midtrans/webhook',
        );
    }

    public static function finish(): string
    {
        if (! app()->environment('staging') || (bool) config('services.midtrans.production')) {
            throw new RuntimeException('Finish URL staging tidak diizinkan.');
        }

        return self::validatedUrl(
            config('services.midtrans.finish_url'),
            config('services.midtrans.staging_finish_host'),
            config('services.midtrans.staging_finish_path'),
        );
    }

    private static function validatedUrl(mixed $configured, mixed $allowedHost, mixed $allowedPath, ?string $requiredPath = null): string
    {
        $url = is_string($configured) ? $configured : '';
        $host = is_string($allowedHost) ? $allowedHost : '';
        $path = is_string($allowedPath) ? $allowedPath : '';
        $parts = parse_url($url);

        if ($url === '' || $host === '' || $path === ''
            || filter_var($url, FILTER_VALIDATE_URL) === false
            || ! is_array($parts)
            || ($parts['scheme'] ?? null) !== 'https'
            || ! isset($parts['host'])
            || isset($parts['user']) || isset($parts['fragment']) || isset($parts['query'])
            || isset($parts['port'])
            || ! hash_equals(strtolower($host), strtolower($parts['host']))
            || ! hash_equals($path, $parts['path'] ?? '/')
            || ($requiredPath !== null && ! hash_equals($requiredPath, $path))
            || ! self::isPublicHostname($host)) {
            throw new RuntimeException('URL Midtrans staging tidak sesuai allowlist HTTPS publik.');
        }

        return $url;
    }

    private static function isPublicHostname(string $host): bool
    {
        $host = strtolower($host);

        return filter_var($host, FILTER_VALIDATE_IP) === false
            && ! in_array($host, ['localhost'], true)
            && (bool) preg_match('/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z/D', $host)
            && ! preg_match('/\.(?:local|localhost|internal|lan)\z/D', $host);
    }
}

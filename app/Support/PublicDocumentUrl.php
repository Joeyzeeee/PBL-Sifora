<?php

namespace App\Support;

final class PublicDocumentUrl
{
    public static function verification(string $token): ?string
    {
        $base = trim((string) config('sifora.documents.public_base_url'));
        $host = strtolower((string) parse_url($base, PHP_URL_HOST));
        if (parse_url($base, PHP_URL_SCHEME) !== 'https'
            || $host === ''
            || in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.trycloudflare.com')
            || str_ends_with($host, '.ngrok-free.app')
            || str_ends_with($host, '.loca.lt')) {
            return null;
        }

        return rtrim($base, '/').'/dokumen/verifikasi/'.$token.'?view=html';
    }
}

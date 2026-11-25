<?php

namespace App\Support;

class MidtransEnvironment
{
    public static function assertServerKeyMatchesEnvironment(string $serverKey): void
    {
        $production = (bool) config('services.midtrans.production', false);
        if (trim($serverKey) === '') {
            throw new \RuntimeException('Midtrans Server Key belum dikonfigurasi.');
        }
        if (app()->environment('production')) {
            if (config('services.midtrans.production') !== true
                || config('services.midtrans.production_merchant_verified') !== true) {
                throw new \RuntimeException('Pembayaran production belum diaktifkan.');
            }
            foreach ([$serverKey, self::signatureSecretKey()] as $credential) {
                if (preg_match('/[[:space:][:cntrl:]]|^(?:SB-|test_|Mid-client-)/i', $credential)) {
                    throw new \RuntimeException('Konfigurasi kredensial Midtrans production tidak valid.');
                }
            }
        }
        if (! app()->environment(['local', 'testing']) && str_starts_with($serverKey, 'test_')) {
            throw new \RuntimeException('Placeholder Midtrans Server Key tidak boleh digunakan.');
        }
        if (! $production && str_starts_with($serverKey, 'Mid-server-')) {
            throw new \RuntimeException('Production Server Key tidak boleh dipakai untuk Midtrans Sandbox. Atur MIDTRANS_SERVER_KEY dari dashboard Sandbox.');
        }
        if ($production && str_starts_with($serverKey, 'SB-Mid-server-')) {
            throw new \RuntimeException('Sandbox Server Key tidak boleh dipakai untuk Midtrans Production.');
        }
    }

    public static function signatureSecretKey(): string
    {
        $secret = trim((string) config('services.midtrans.signature_secret_key'));
        if ($secret !== '') {
            return $secret;
        }

        // Never use the legacy fallback in staging. Older merchants may opt in
        // elsewhere only after confirming both keys are actually identical.
        if (! app()->environment('staging')
            && (bool) config('services.midtrans.legacy_server_key_signature', false)) {
            return trim((string) config('services.midtrans.server_key'));
        }

        throw new \RuntimeException('Midtrans Signature Secret Key belum dikonfigurasi.');
    }
}

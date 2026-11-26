<?php

namespace App\Support;

class MidtransEnvironment
{
    private const SANDBOX_SERVER_PREFIX = 'SB-Mid-server-';

    private const LIVE_SERVER_PREFIX = 'Mid-server-';

    /**
     * Validate Server Key compatibility with active Midtrans mode without silently altering secret values.
     */
    public static function assertServerKeyMatchesEnvironment(string $serverKey): void
    {
        $production = (bool) config('services.midtrans.production', false);

        if ($serverKey === '' || trim($serverKey) === '') {
            throw new \RuntimeException('Midtrans Server Key belum dikonfigurasi.');
        }

        // Reject whitespace, control characters, non-ASCII, and ':' (RFC 7617 HTTP Basic Auth delimiter)
        // across all environments without trimming or normalizing the configured secret.
        if (self::hasUnsafeTransportCharacters($serverKey)) {
            throw new \RuntimeException('Midtrans Server Key mengandung karakter yang tidak diizinkan untuk autentikasi HTTP.');
        }

        if (self::isClientKey($serverKey)) {
            throw new \RuntimeException('Client Key Midtrans tidak dapat digunakan sebagai Server Key.');
        }

        if (! app()->environment(['local', 'testing']) && self::isPlaceholderCredential($serverKey)) {
            throw new \RuntimeException('Placeholder Midtrans Server Key tidak boleh digunakan.');
        }

        if (! $production && str_starts_with($serverKey, self::LIVE_SERVER_PREFIX)) {
            throw new \RuntimeException('Production Server Key tidak boleh dipakai untuk Midtrans Sandbox. Atur MIDTRANS_SERVER_KEY dari dashboard Sandbox.');
        }

        if ($production && str_starts_with($serverKey, self::SANDBOX_SERVER_PREFIX)) {
            throw new \RuntimeException('Sandbox Server Key tidak boleh dipakai untuk Midtrans Production.');
        }

        if (ProductionDemo::enabled()) {
            if ((bool) config('services.midtrans.legacy_server_key_signature', false) !== false) {
                throw new \RuntimeException('Mode demonstrasi mewajibkan MIDTRANS_LEGACY_SERVER_KEY_SIGNATURE=false.');
            }

            $secret = self::signatureSecretKey();
            if (config('services.midtrans.production') !== false
                || ! self::isValidSandboxServerKey($serverKey)
                || ! self::isValidDemoSignatureSecret($secret, $serverKey)) {
                throw new \RuntimeException('Mode demonstrasi membutuhkan kredensial Midtrans Sandbox.');
            }
        } elseif (app()->environment('production')) {
            if (config('services.midtrans.production') !== true
                || config('services.midtrans.production_merchant_verified') !== true) {
                throw new \RuntimeException('Pembayaran production belum diaktifkan.');
            }

            $secret = self::signatureSecretKey();
            foreach ([$serverKey, $secret] as $credential) {
                if (preg_match('/[[:space:][:cntrl:]]|^(?:SB-|test_|Mid-client-)/i', $credential)
                    || self::isPlaceholderCredential($credential)) {
                    throw new \RuntimeException('Konfigurasi kredensial Midtrans production tidak valid.');
                }
            }
        }
    }

    /**
     * Resolve Signature Secret Key without silent trimming or normalization.
     */
    public static function signatureSecretKey(): string
    {
        $rawSecret = config('services.midtrans.signature_secret_key');
        $secret = is_string($rawSecret) ? $rawSecret : '';

        if ($secret !== '' && trim($secret) !== '') {
            if (preg_match('/[[:space:][:cntrl:]]/', $secret)) {
                throw new \RuntimeException('Midtrans Signature Secret Key mengandung whitespace atau karakter kontrol.');
            }

            return $secret;
        }

        // Never use the legacy fallback in staging or Production Demo. Older merchants may opt in
        // elsewhere only after confirming both keys are actually identical.
        if (! ProductionDemo::enabled() && ! app()->environment('staging')
            && (bool) config('services.midtrans.legacy_server_key_signature', false)) {
            $serverKey = config('services.midtrans.server_key');
            $serverSecret = is_string($serverKey) ? $serverKey : '';
            if ($serverSecret !== '' && ! preg_match('/[[:space:][:cntrl:]]/', $serverSecret)) {
                return $serverSecret;
            }
        }

        throw new \RuntimeException('Midtrans Signature Secret Key belum dikonfigurasi.');
    }

    /**
     * Validate Server Key for Sandbox / Production Demo:
     * - Rejects empty, whitespace, control characters, ':', Client Keys, Live Keys, and placeholders.
     * - Recognizes classic SB-Mid-server-... keys with any printable non-':' ASCII token characters.
     * - Keeps existing compatibility for generic Access Key formats ([A-Za-z0-9][A-Za-z0-9._+/=-]{15,})
     *   without widening unprefixed character classes; environment isolation relies on MIDTRANS_PRODUCTION=false
     *   and explicit Sandbox API/Snap host enforcement rather than key length alone.
     */
    private static function isValidSandboxServerKey(string $serverKey): bool
    {
        if (self::hasUnsafeTransportCharacters($serverKey)
            || self::isClientKey($serverKey)
            || self::isPlaceholderCredential($serverKey)
            || str_starts_with($serverKey, self::LIVE_SERVER_PREFIX)) {
            return false;
        }

        // Explicit positive identification for classic Midtrans Sandbox Server Key (SB-Mid-server-<token>).
        if (str_starts_with($serverKey, self::SANDBOX_SERVER_PREFIX)) {
            return (bool) preg_match('/^SB-Mid-server-[\x21-\x39\x3B-\x7E]{6,}$/', $serverKey);
        }

        // Keep existing narrow generic credential compatibility without widening unprefixed punctuation.
        return (bool) preg_match('/^[A-Za-z0-9][A-Za-z0-9._+\/=-]{15,}$/', $serverKey);
    }

    /**
     * Validate Signature Secret Key separately from Server Key according to its HMAC-SHA512 role.
     * Accepts distinct Sandbox secrets including SB-Mid-server-... format while rejecting Live,
     * Client, placeholder, whitespace/control chars, short secrets, and identical Server Keys.
     */
    private static function isValidDemoSignatureSecret(string $secret, string $serverKey): bool
    {
        if ($secret === ''
            || preg_match('/[[:space:][:cntrl:]]/', $secret)
            || ! preg_match('/^[\x21-\x7E]{16,}$/', $secret)
            || self::isClientKey($secret)
            || self::isPlaceholderCredential($secret)
            || str_starts_with($secret, self::LIVE_SERVER_PREFIX)
            || hash_equals($serverKey, $secret)) {
            return false;
        }

        return true;
    }

    private static function hasUnsafeTransportCharacters(string $credential): bool
    {
        return $credential === ''
            || str_contains($credential, ':')
            || (bool) preg_match('/[[:space:][:cntrl:]]/', $credential)
            || ! (bool) preg_match('/^[\x21-\x7E]+$/', $credential);
    }

    private static function isClientKey(string $credential): bool
    {
        return (bool) preg_match('/^(?:SB-)?Mid-client-/i', $credential);
    }

    private static function isPlaceholderCredential(string $credential): bool
    {
        return (bool) preg_match('/^(?:test_|placeholder|your-|changeme|dummy|<)/i', $credential);
    }
}

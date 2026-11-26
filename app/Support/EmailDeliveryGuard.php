<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Testing\Fakes\MailFake;
use Illuminate\Support\Testing\Fakes\NotificationFake;

/**
 * Fail-closed email delivery guard for SIFORA Production Demo & Dynamic Personal Delivery.
 *
 * - Enforces explicit policy mode: allowlist (default), dynamic, disabled (unknown -> disabled).
 * - Requires scoped application authorization context in dynamic mode (blocks arbitrary Mail::raw / CC / BCC / CRLF).
 * - Enforces atomic rate limits, resend cooldowns, and two-tier global daily SMTP budget via Cache::lock.
 * - Distinguishes simulated transports (array, log, null, mixed failover/roundrobin) from real SMTP/API transports.
 * - Preserves compatibility with Laravel Mail::fake() and Notification::fake() during automated tests.
 */
final class EmailDeliveryGuard
{
    public const MODE_ALLOWLIST = 'allowlist';

    public const MODE_DYNAMIC = 'dynamic';

    public const MODE_DISABLED = 'disabled';

    // Public / self-service email purposes (subject to hourly/daily per-recipient caps and non-reserved daily budget).
    public const PURPOSE_GUEST_TRACKING_SUBMISSION = 'guest_tracking_submission';

    public const PURPOSE_GUEST_TRACKING_RENEWAL = 'guest_tracking_renewal';

    public const PURPOSE_AUTH_PASSWORD_RESET = 'auth_password_reset';

    public const PURPOSE_AUTH_EMAIL_VERIFICATION = 'auth_email_verification';

    // Critical / internal operational workflow purposes (protected by reserved daily SMTP capacity).
    public const PURPOSE_GUEST_INVOICE = 'guest_invoice';

    public const PURPOSE_GUEST_PAYMENT_CONFIRMED = 'guest_payment_confirmed';

    public const PURPOSE_GUEST_BOOKING_STATUS = 'guest_booking_status';

    public const PURPOSE_APPROVAL_ACTION_REQUIRED = 'approval_action_required';

    public const PURPOSE_APPROVAL_REMINDER = 'approval_reminder';

    private const PUBLIC_PURPOSES = [
        self::PURPOSE_GUEST_TRACKING_SUBMISSION,
        self::PURPOSE_GUEST_TRACKING_RENEWAL,
        self::PURPOSE_AUTH_PASSWORD_RESET,
        self::PURPOSE_AUTH_EMAIL_VERIFICATION,
    ];

    private const INTERNAL_PURPOSES = [
        self::PURPOSE_GUEST_INVOICE,
        self::PURPOSE_GUEST_PAYMENT_CONFIRMED,
        self::PURPOSE_GUEST_BOOKING_STATUS,
        self::PURPOSE_APPROVAL_ACTION_REQUIRED,
        self::PURPOSE_APPROVAL_REMINDER,
    ];

    /** Mailer drivers that transmit messages outside the local application boundary. */
    private const REAL_TRANSPORTS = ['smtp', 'ses', 'ses-v2', 'postmark', 'resend', 'sendmail', 'mailgun'];

    /** @var list<list<string>> Stack of captured MessageSent mailer names for tracked sends. */
    private static array $trackedSendStack = [];

    /**
     * Stack of scoped recipient authorizations for dynamic delivery defense-in-depth.
     *
     * @var list<array{purpose: string, recipients: list<string>, sends_used: int, max_sends: int}>
     */
    private static array $contextStack = [];

    /**
     * In-process quota reservations registered by authorizeAndReserveQuota(), keyed by "purpose|normalized_email".
     *
     * @var array<string, int>
     */
    private static array $reservedDispatches = [];

    /**
     * Resolve email recipient policy mode with fail-closed normalization.
     * Unrecognized values degrade safely to 'disabled'.
     */
    public static function recipientMode(): string
    {
        $raw = config('sifora.email_recipient_mode', self::MODE_ALLOWLIST);
        if ($raw === null || trim((string) $raw) === '') {
            return self::MODE_ALLOWLIST;
        }

        $normalized = mb_strtolower(trim((string) $raw));

        return match ($normalized) {
            self::MODE_ALLOWLIST, self::MODE_DYNAMIC, self::MODE_DISABLED => $normalized,
            default => self::MODE_DISABLED,
        };
    }

    public static function isDisabledMode(): bool
    {
        return self::recipientMode() === self::MODE_DISABLED;
    }

    public static function isDynamicMode(): bool
    {
        return self::recipientMode() === self::MODE_DYNAMIC;
    }

    public static function isValidPurpose(string $purpose): bool
    {
        return in_array($purpose, [...self::PUBLIC_PURPOSES, ...self::INTERNAL_PURPOSES], true);
    }

    public static function isPublicPurpose(string $purpose): bool
    {
        return in_array($purpose, self::PUBLIC_PURPOSES, true);
    }

    public static function isValidEmailAddress(?string $email): bool
    {
        if (! is_string($email)) {
            return false;
        }

        if (preg_match('/[\r\n\0]/', $email) === 1) {
            return false;
        }

        $trimmed = trim($email);
        if ($trimmed === '' || strlen($trimmed) > 255) {
            return false;
        }

        return filter_var($trimmed, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function normalizeEmail(?string $email): ?string
    {
        if (! self::isValidEmailAddress($email)) {
            return null;
        }

        return mb_strtolower(trim((string) $email));
    }

    public static function hasCleanSubject(?string $subject): bool
    {
        if ($subject === null) {
            return true;
        }

        return preg_match('/[\r\n\0]/', $subject) !== 1;
    }

    /**
     * Clear any active authorization, tracking, or reservation contexts (must run between queue jobs).
     */
    public static function clearContexts(): void
    {
        self::$contextStack = [];
        self::$trackedSendStack = [];
        self::$reservedDispatches = [];
    }

    /**
     * Execute callback inside an explicit recipient & purpose authorization scope.
     *
     * @param  list<string>  $recipients
     */
    public static function withAuthorizedContext(string $purpose, array $recipients, callable $callback): mixed
    {
        if (! self::isValidPurpose($purpose)) {
            self::logBlocked($purpose, $recipients[0] ?? null, 'Tujuan pengiriman email pada context tidak dikenal.');
            $normalized = [];
        } else {
            $normalized = [];
            foreach ($recipients as $recipient) {
                $clean = self::normalizeEmail($recipient);
                if ($clean !== null) {
                    $normalized[] = $clean;
                }
            }
            $normalized = array_values(array_unique($normalized));

            // Nested contexts may only narrow the outer recipient scope, never widen it or change purpose.
            if (self::$contextStack !== []) {
                $parent = self::$contextStack[array_key_last(self::$contextStack)];
                if ($parent['purpose'] !== $purpose) {
                    $normalized = [];
                } else {
                    $normalized = array_values(array_intersect($normalized, $parent['recipients']));
                }
            }
        }

        self::$contextStack[] = [
            'purpose' => $purpose,
            'recipients' => $normalized,
            'sends_used' => 0,
            'max_sends' => count($normalized),
        ];

        try {
            return $callback();
        } finally {
            $popped = array_pop(self::$contextStack);
            if (is_array($popped)) {
                foreach ($popped['recipients'] as $addr) {
                    unset(self::$reservedDispatches["{$popped['purpose']}|{$addr}"]);
                }
            }
        }
    }

    /**
     * Authorize an intended email dispatch and atomically reserve quota/budget slots.
     *
     * @return array{allowed: bool, code: string, reason: string|null}
     */
    public static function authorizeAndReserveQuota(
        string $purpose,
        ?string $recipientEmail,
        bool $enforceCooldown = false,
        bool $enforceRecipientRate = true,
    ): array {
        if (! self::isValidPurpose($purpose)) {
            self::logBlocked($purpose, $recipientEmail, 'Tujuan pengiriman email tidak dikenal.');

            return [
                'allowed' => false,
                'code' => 'invalid_purpose',
                'reason' => 'Tujuan pengiriman email tidak dikenal.',
            ];
        }

        if (self::isDisabledMode()) {
            self::logBlocked($purpose, $recipientEmail, 'Kebijakan pengiriman email sedang dinonaktifkan (disabled).');

            return [
                'allowed' => false,
                'code' => 'disabled',
                'reason' => 'Pengiriman email sedang dinonaktifkan sementara oleh administrator.',
            ];
        }

        $normalized = self::normalizeEmail($recipientEmail);
        if ($normalized === null) {
            self::logBlocked($purpose, $recipientEmail, 'Alamat email penerima tidak valid atau mengandung karakter terlarang.');

            return [
                'allowed' => false,
                'code' => 'invalid_email',
                'reason' => 'Alamat email penerima tidak valid.',
            ];
        }

        if (self::recipientMode() === self::MODE_ALLOWLIST && ! self::isRecipientAllowed($normalized)) {
            self::logBlocked($purpose, $normalized, 'Penerima tidak masuk daftar allowlist email.');

            return [
                'allowed' => false,
                'code' => 'allowlist_blocked',
                'reason' => 'Pengiriman diblokir oleh kebijakan allowlist email.',
            ];
        }

        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $now = now($timezone);
        $dayKey = $now->format('Y-m-d');
        $hourKey = $now->format('Y-m-d-H');
        $emailHash = sha1(self::quotaBucketIdentity($normalized));

        $isPublic = self::isPublicPurpose($purpose);
        $cooldownSeconds = max(0, (int) config('sifora.email_resend_cooldown_seconds', 60));
        $hourlyLimit = max(1, (int) config('sifora.email_recipient_hourly_limit', 5));
        $dailyLimit = max(1, (int) config('sifora.email_recipient_daily_limit', 10));
        $globalBudget = max(1, (int) config('sifora.email_global_daily_budget', 100));
        $internalReserve = max(0, min($globalBudget, (int) config('sifora.email_internal_reserve', 20)));
        $publicDailyCap = max(0, $globalBudget - $internalReserve);

        try {
            return Cache::lock('sifora:email_guard:quota_lock', 10)->block(10, function () use (
                $purpose,
                $normalized,
                $enforceCooldown,
                $enforceRecipientRate,
                $isPublic,
                $cooldownSeconds,
                $hourlyLimit,
                $dailyLimit,
                $globalBudget,
                $publicDailyCap,
                $dayKey,
                $hourKey,
                $emailHash,
                $now,
            ): array {
                $globalKey = "sifora:email_budget:global:{$dayKey}";
                $publicKey = "sifora:email_budget:public:{$dayKey}";
                $recipientHourlyKey = "sifora:email_quota:hr:{$emailHash}:{$hourKey}";
                $recipientDailyKey = "sifora:email_quota:day:{$emailHash}:{$dayKey}";
                $cooldownKey = "sifora:email_cooldown:{$purpose}:{$emailHash}";

                if ($isPublic && $enforceCooldown && $cooldownSeconds > 0 && Cache::has($cooldownKey)) {
                    self::logBlocked($purpose, $normalized, 'Melewati batas jeda pengiriman ulang email (cooldown).');

                    return [
                        'allowed' => false,
                        'code' => 'cooldown',
                        'reason' => "Tunggu {$cooldownSeconds} detik sebelum meminta email baru.",
                    ];
                }

                if ($isPublic && $enforceRecipientRate) {
                    $recipientHourly = (int) Cache::get($recipientHourlyKey, 0);
                    if ($recipientHourly >= $hourlyLimit) {
                        self::logBlocked($purpose, $normalized, 'Melewati batas pengiriman email per jam untuk penerima ini.');

                        return [
                            'allowed' => false,
                            'code' => 'recipient_hourly_limit',
                            'reason' => 'Batas pengiriman email per jam untuk alamat ini tercapai.',
                        ];
                    }

                    $recipientDaily = (int) Cache::get($recipientDailyKey, 0);
                    if ($recipientDaily >= $dailyLimit) {
                        self::logBlocked($purpose, $normalized, 'Melewati batas pengiriman email harian untuk penerima ini.');

                        return [
                            'allowed' => false,
                            'code' => 'recipient_daily_limit',
                            'reason' => 'Batas pengiriman email harian untuk alamat ini tercapai.',
                        ];
                    }
                }

                $globalCount = (int) Cache::get($globalKey, 0);
                if ($globalCount >= $globalBudget) {
                    self::logBlocked($purpose, $normalized, 'Anggaran pengiriman SMTP harian global telah habis.');

                    return [
                        'allowed' => false,
                        'code' => 'global_budget_exhausted',
                        'reason' => 'Kuota pengiriman email harian sistem sedang penuh.',
                    ];
                }

                if ($isPublic) {
                    $publicCount = (int) Cache::get($publicKey, 0);
                    if ($publicCount >= $publicDailyCap) {
                        self::logBlocked($purpose, $normalized, 'Kuota email publik harian penuh; sisa anggaran dicadangkan untuk notifikasi operasional penting.');

                        return [
                            'allowed' => false,
                            'code' => 'public_budget_exhausted',
                            'reason' => 'Kuota permintaan email publik harian sedang penuh; sisa kuota dicadangkan untuk proses persetujuan dan pembayaran.',
                        ];
                    }
                }

                // Reserve slots atomically only after all policy & quota gates pass.
                $endOfDayTtl = max(60, (int) $now->copy()->endOfDay()->diffInSeconds($now) + 60);
                $endOfHourTtl = max(60, (int) $now->copy()->endOfHour()->diffInSeconds($now) + 60);

                if (! Cache::put($globalKey, $globalCount + 1, $endOfDayTtl)) {
                    self::logBlocked($purpose, $normalized, 'Gagal menyimpan counter kuota global ke cache; fail-closed.');

                    return [
                        'allowed' => false,
                        'code' => 'quota_unavailable',
                        'reason' => 'Layanan pembatasan kuota pengiriman email gagal mencatat penggunaan kuota.',
                    ];
                }

                if ($isPublic) {
                    $publicCount = (int) Cache::get($publicKey, 0);
                    $writesOk = Cache::put($publicKey, $publicCount + 1, $endOfDayTtl);

                    if ($writesOk && $enforceRecipientRate) {
                        $writesOk = Cache::put($recipientHourlyKey, (int) Cache::get($recipientHourlyKey, 0) + 1, $endOfHourTtl)
                            && Cache::put($recipientDailyKey, (int) Cache::get($recipientDailyKey, 0) + 1, $endOfDayTtl);
                    }

                    if ($writesOk && $enforceCooldown && $cooldownSeconds > 0) {
                        $writesOk = Cache::put($cooldownKey, true, $cooldownSeconds);
                    }

                    if (! $writesOk) {
                        Cache::put($globalKey, $globalCount, $endOfDayTtl);
                        self::logBlocked($purpose, $normalized, 'Gagal menyimpan counter kuota publik/rate-limit ke cache; fail-closed.');

                        return [
                            'allowed' => false,
                            'code' => 'quota_unavailable',
                            'reason' => 'Layanan pembatasan kuota pengiriman email gagal mencatat batas publik.',
                        ];
                    }
                }

                $reservationKey = "{$purpose}|{$normalized}";
                self::$reservedDispatches[$reservationKey] = (self::$reservedDispatches[$reservationKey] ?? 0) + 1;

                return [
                    'allowed' => true,
                    'code' => 'allowed',
                    'reason' => null,
                ];
            });
        } catch (\Throwable $exception) {
            self::logBlocked($purpose, $normalized, 'Lock/cache pembatasan kuota email gagal atau timeout; fail-closed.');
            report($exception);

            return [
                'allowed' => false,
                'code' => 'quota_unavailable',
                'reason' => 'Layanan pembatasan kuota pengiriman email sedang sibuk atau tidak tersedia.',
            ];
        }
    }

    /**
     * Defense-in-depth validation inside Laravel MessageSending event.
     *
     * @param  list<string>  $recipients
     */
    public static function canTransmitMessage(array $recipients, ?string $subject = null): array
    {
        if (self::isDisabledMode()) {
            return ['allowed' => false, 'reason' => 'Kebijakan pengiriman email sedang dinonaktifkan (disabled).'];
        }

        if (! self::hasCleanSubject($subject)) {
            return ['allowed' => false, 'reason' => 'Subjek email mengandung karakter kontrol terlarang (CRLF injection).'];
        }

        if ($recipients === []) {
            return ['allowed' => false, 'reason' => 'Tidak ada alamat penerima yang valid.'];
        }

        $normalizedRecipients = [];
        foreach ($recipients as $recipient) {
            $normalized = self::normalizeEmail($recipient);
            if ($normalized === null) {
                return ['allowed' => false, 'reason' => 'Alamat penerima tidak valid atau mengandung karakter terlarang.'];
            }
            $normalizedRecipients[] = $normalized;
        }
        $normalizedRecipients = array_values(array_unique($normalizedRecipients));

        $mode = self::recipientMode();
        if ($mode === self::MODE_ALLOWLIST) {
            if (! self::requiresAllowlist()) {
                return ['allowed' => true, 'reason' => null];
            }

            foreach ($normalizedRecipients as $normalized) {
                if (! self::isRecipientAllowed($normalized)) {
                    return ['allowed' => false, 'reason' => 'Penerima tidak masuk daftar allowlist email demonstrasi.'];
                }
            }

            return ['allowed' => true, 'reason' => null];
        }

        // Dynamic mode MUST originate inside an explicit authorized application context with valid quota reservation.
        $topIndex = self::$contextStack === [] ? null : array_key_last(self::$contextStack);
        $top = $topIndex === null ? null : self::$contextStack[$topIndex];
        if ($top === null || ! self::isValidPurpose($top['purpose']) || $top['recipients'] === []) {
            return ['allowed' => false, 'reason' => 'Pengiriman email di luar konteks aplikasi yang diotorisasi diblokir.'];
        }

        if ($top['sends_used'] >= $top['max_sends']) {
            return ['allowed' => false, 'reason' => 'Konteks otorisasi pengiriman email sudah habis digunakan.'];
        }

        foreach ($normalizedRecipients as $normalized) {
            if (! in_array($normalized, $top['recipients'], true)) {
                return ['allowed' => false, 'reason' => 'Penerima (To/CC/BCC) tidak sesuai dengan penerima konteks yang diotorisasi.'];
            }

            $reservationKey = "{$top['purpose']}|{$normalized}";
            if ((self::$reservedDispatches[$reservationKey] ?? 0) <= 0) {
                return ['allowed' => false, 'reason' => 'Pengiriman email tidak memiliki reservasi kuota yang sah.'];
            }
        }

        if (($top['sends_used'] + count($normalizedRecipients)) > $top['max_sends']) {
            return ['allowed' => false, 'reason' => 'Jumlah penerima melebihi alokasi konteks otorisasi.'];
        }

        // Consume in-process reservations atomically so a single reservation/context cannot be replayed.
        foreach ($normalizedRecipients as $normalized) {
            $reservationKey = "{$top['purpose']}|{$normalized}";
            self::$reservedDispatches[$reservationKey]--;
            if (self::$reservedDispatches[$reservationKey] <= 0) {
                unset(self::$reservedDispatches[$reservationKey]);
            }
        }
        self::$contextStack[$topIndex]['sends_used'] += count($normalizedRecipients);

        return ['allowed' => true, 'reason' => null];
    }

    /**
     * Canonicalize common plus-address aliases (e.g. user+tag@gmail.com) strictly for public rate-limit buckets,
     * while preserving the exact recipient address for delivery, allowlist, and context verification.
     */
    private static function quotaBucketIdentity(string $normalizedEmail): string
    {
        if (! str_contains($normalizedEmail, '@')) {
            return $normalizedEmail;
        }

        [$local, $domain] = explode('@', $normalizedEmail, 2);
        if (str_contains($local, '+')) {
            $local = explode('+', $local, 2)[0];
        }
        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            $local = str_replace('.', '', $local);
            $domain = 'gmail.com';
        }

        return "{$local}@{$domain}";
    }

    /**
     * Whether the configured mailer (and all sub-mailers for failover/roundrobin) uses a real external transport.
     * Fail-closed: mixed failover/roundrobin (e.g. ['smtp', 'log']) returns false.
     *
     * @param  array<string, bool>  $visited
     */
    public static function isRealTransport(?string $mailerName = null, array $visited = []): bool
    {
        $mailer = $mailerName ?? (string) config('mail.default', 'log');
        if (isset($visited[$mailer])) {
            return false;
        }
        $visited[$mailer] = true;

        $transport = self::resolveTransport($mailer);

        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            $subMailers = (array) config("mail.mailers.{$mailer}.mailers", []);
            if ($subMailers === []) {
                return false;
            }

            foreach ($subMailers as $sub) {
                if (! is_string($sub) || ! self::isRealTransport($sub, $visited)) {
                    return false;
                }
            }

            return true;
        }

        return in_array($transport, self::REAL_TRANSPORTS, true);
    }

    /**
     * Whether the configured default/named mailer is simulated or unprovable (array, log, null, mixed failover, unknown).
     */
    public static function isSimulatedTransport(?string $mailerName = null): bool
    {
        return ! self::isRealTransport($mailerName);
    }

    /**
     * True when Laravel's Mail::fake() is currently swapped onto the Mail facade.
     */
    public static function isMailFakeActive(): bool
    {
        return Mail::getFacadeRoot() instanceof MailFake;
    }

    /**
     * True when Laravel's Notification::fake() is currently swapped onto the Notification facade.
     */
    public static function isNotificationFakeActive(): bool
    {
        return Notification::getFacadeRoot() instanceof NotificationFake;
    }

    /**
     * Record a MessageSent event from Laravel Mailer for the currently tracked send scope.
     */
    public static function recordMessageSent(?string $mailerName): void
    {
        if (self::$trackedSendStack === []) {
            return;
        }

        $top = array_key_last(self::$trackedSendStack);
        self::$trackedSendStack[$top][] = $mailerName ?? (string) config('mail.default', 'log');
    }

    /**
     * Execute a mail/notification send closure while tracking whether MessageSending allowed
     * actual transmission and which concrete mailer handled it.
     *
     * @return array{outcome: 'sent'|'simulated'|'blocked', mailer: string|null}
     */
    public static function trackMailDelivery(callable $callback, string $channel = 'mail'): array
    {
        $fakeActive = $channel === 'notification'
            ? self::isNotificationFakeActive()
            : self::isMailFakeActive();

        self::$trackedSendStack[] = [];
        try {
            $callback();
        } finally {
            $captured = array_pop(self::$trackedSendStack) ?? [];
        }

        if ($fakeActive) {
            if (self::isDisabledMode()) {
                return [
                    'outcome' => 'blocked',
                    'mailer' => null,
                ];
            }

            // Note: NotificationFake / MailFake bypass Symfony MessageSent events.
            return [
                'outcome' => 'sent',
                'mailer' => (string) config('mail.default', 'array'),
            ];
        }

        if ($captured === []) {
            // Cancelled by a MessageSending listener (or nothing transmitted).
            return [
                'outcome' => 'blocked',
                'mailer' => null,
            ];
        }

        foreach ($captured as $usedMailer) {
            if (! self::isRealTransport($usedMailer)) {
                return [
                    'outcome' => 'simulated',
                    'mailer' => $usedMailer,
                ];
            }
        }

        return [
            'outcome' => 'sent',
            'mailer' => $captured[0],
        ];
    }

    /**
     * Whether delivery timestamps/status ('sent', last_notified_at) may be recorded on transport acceptance.
     * Real network transports and explicit test fakes return true; simulated mailers (array/log) return false.
     */
    public static function shouldMarkDelivered(string $channel = 'mail', ?string $mailerName = null): bool
    {
        if ($channel === 'notification' && self::isNotificationFakeActive()) {
            return true;
        }

        if ($channel === 'mail' && self::isMailFakeActive()) {
            return true;
        }

        return self::isRealTransport($mailerName);
    }

    /**
     * Determine rental_invoices.email_status after a mail send call completes without throwing.
     */
    public static function resolveInvoiceEmailStatus(?string $mailerName = null): string
    {
        return self::shouldMarkDelivered('mail', $mailerName) ? 'sent' : 'simulated';
    }

    /**
     * Whether recipient allowlist enforcement is required in the current runtime state.
     * Applies only when policy mode is 'allowlist'.
     */
    public static function requiresAllowlist(): bool
    {
        if (self::recipientMode() !== self::MODE_ALLOWLIST) {
            return false;
        }

        return ProductionDemo::enabled() || config('sifora.email_allowlist_enforced') === true;
    }

    /**
     * Normalised list of allowed recipient email addresses from configuration.
     *
     * @return list<string>
     */
    public static function allowlist(): array
    {
        $configured = config('sifora.email_allowlist', []);
        if (is_string($configured)) {
            $configured = explode(',', $configured);
        }

        if (! is_array($configured)) {
            return [];
        }

        $items = [];
        foreach ($configured as $entry) {
            $normalized = mb_strtolower(trim((string) $entry));
            if ($normalized !== '') {
                $items[] = $normalized;
            }
        }

        return array_values(array_unique($items));
    }

    /**
     * Check whether the recipient email address passes static policy (disabled / invalid / allowlist).
     *
     * Note: For actual dispatches in dynamic mode, use authorizeAndReserveQuota() + withAuthorizedContext().
     */
    public static function isRecipientAllowed(?string $email): bool
    {
        if (self::isDisabledMode()) {
            return false;
        }

        $normalized = self::normalizeEmail($email);
        if ($normalized === null) {
            return false;
        }

        if (self::recipientMode() === self::MODE_DYNAMIC) {
            return true;
        }

        if (! self::requiresAllowlist()) {
            return true;
        }

        $allowlist = self::allowlist();
        if ($allowlist === []) {
            return false;
        }

        return in_array($normalized, $allowlist, true);
    }

    /**
     * Record a blocked delivery event safely without leaking recipient address, token, URL, or credentials.
     */
    public static function logBlocked(string $context, ?string $email, string $reason): void
    {
        Log::info('EmailDeliveryGuard: pengiriman email diblokir.', [
            'context' => $context,
            'policy_mode' => self::recipientMode(),
            'recipient_domain' => self::domainOf($email),
            'reason' => $reason,
            'mailer' => (string) config('mail.default', 'log'),
            'transport' => self::resolveTransport((string) config('mail.default', 'log')),
            'demo_mode' => ProductionDemo::enabled(),
        ]);
    }

    /**
     * Redact email addresses, signed URLs/tokens, passwords, and query strings before persisting/logging errors.
     */
    public static function sanitizeErrorMessage(string $message, int $limit = 1000): string
    {
        $sanitized = preg_replace('/https?:\/\/[^\s"\']+/i', '[redacted-url]', $message) ?? $message;
        $sanitized = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[redacted-email]', $sanitized) ?? $sanitized;
        $sanitized = preg_replace('/(password|secret|token|signature|apikey|api_key)\s*[:=]\s*\S+/i', '$1=[redacted]', $sanitized) ?? $sanitized;

        return Str::limit($sanitized, $limit);
    }

    public static function resolveTransport(?string $mailerName = null): string
    {
        $mailer = $mailerName ?? (string) config('mail.default', 'log');
        $transport = config("mail.mailers.{$mailer}.transport", $mailer);

        return strtolower((string) $transport);
    }

    private static function domainOf(?string $email): string
    {
        if (! is_string($email) || ! str_contains($email, '@')) {
            return '(unavailable)';
        }

        $parts = explode('@', $email, 2);

        return strtolower(trim($parts[1] ?? '')) ?: '(unavailable)';
    }
}

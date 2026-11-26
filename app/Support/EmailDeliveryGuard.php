<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Testing\Fakes\MailFake;
use Illuminate\Support\Testing\Fakes\NotificationFake;

/**
 * Fail-closed email delivery guard for SIFORA Production Demo safety.
 *
 * - Distinguishes simulated transports (array, log, null, mixed failover/roundrobin)
 *   from verifiable external transports (smtp, ses, postmark, resend, sendmail, mailgun).
 * - Tracks synchronous MessageSent events so MessageSending cancellations are never miscounted as sent.
 * - Preserves compatibility with Laravel Mail::fake() and Notification::fake() during automated tests.
 * - Enforces a fail-closed recipient allowlist in Production Demo (and when explicitly enabled).
 * - Prevents PII/secret/URL leakage in logs and error columns.
 */
final class EmailDeliveryGuard
{
    /** Mailer drivers that transmit messages outside the local application boundary. */
    private const REAL_TRANSPORTS = ['smtp', 'ses', 'ses-v2', 'postmark', 'resend', 'sendmail', 'mailgun'];

    /** @var list<list<string>> Stack of captured MessageSent mailer names for tracked sends. */
    private static array $trackedSendStack = [];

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
     * Always fail-closed in Production Demo; can also be enabled explicitly via config.
     */
    public static function requiresAllowlist(): bool
    {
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
     * Check whether the recipient email address is allowed to receive email.
     *
     * Fail-closed when allowlist enforcement is active: empty or unset allowlist blocks everyone.
     * Never redirects emails to another recipient.
     */
    public static function isRecipientAllowed(?string $email): bool
    {
        if (! is_string($email) || trim($email) === '') {
            return false;
        }

        if (! self::requiresAllowlist()) {
            return true;
        }

        $allowlist = self::allowlist();
        if ($allowlist === []) {
            return false;
        }

        $normalized = mb_strtolower(trim($email));

        return in_array($normalized, $allowlist, true);
    }

    /**
     * Record a blocked delivery event safely without leaking recipient address, token, URL, or credentials.
     */
    public static function logBlocked(string $context, ?string $email, string $reason): void
    {
        Log::info('EmailDeliveryGuard: pengiriman email diblokir.', [
            'context' => $context,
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

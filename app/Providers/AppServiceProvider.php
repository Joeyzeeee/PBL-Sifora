<?php

namespace App\Providers;

use App\Models\Booking;
use App\Policies\BookingPolicy;
use App\Support\EmailDeliveryGuard;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Booking::class, BookingPolicy::class);

        RateLimiter::for('guest-booking', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(15)->by($request->ip()),
        ]);

        RateLimiter::for('guest-track-renew', fn (Request $request) => [
            Limit::perMinute(3)->by($request->ip()),
            Limit::perHour(10)->by($request->ip()),
        ]);

        RateLimiter::for('password-reset', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(10)->by($request->ip()),
        ]);

        // Clear any scoped email authorization contexts across queued job boundaries in long-running workers.
        Queue::after(static fn () => EmailDeliveryGuard::clearContexts());
        Queue::failing(static fn () => EmailDeliveryGuard::clearContexts());
        Queue::exceptionOccurred(static fn () => EmailDeliveryGuard::clearContexts());

        // Fail-closed defense-in-depth guard: validates mode, scoped dynamic context, To/CC/BCC, and CRLF safety.
        Event::listen(MessageSending::class, function (MessageSending $event): ?bool {
            if (EmailDeliveryGuard::isMailFakeActive() && ! EmailDeliveryGuard::isDisabledMode()) {
                return null;
            }

            $recipients = [];
            foreach (['getTo', 'getCc', 'getBcc'] as $getter) {
                foreach ($event->message->{$getter}() ?? [] as $address) {
                    if (method_exists($address, 'getAddress')) {
                        $recipients[] = (string) $address->getAddress();
                    }
                }
            }

            $subject = method_exists($event->message, 'getSubject')
                ? $event->message->getSubject()
                : null;

            $check = EmailDeliveryGuard::canTransmitMessage($recipients, is_string($subject) ? $subject : null);
            if (! $check['allowed']) {
                EmailDeliveryGuard::logBlocked(
                    'MessageSendingGuard',
                    $recipients[0] ?? null,
                    $check['reason'] ?? 'Pengiriman diblokir oleh EmailDeliveryGuard.'
                );

                return false;
            }

            return null;
        });

        Event::listen(MessageSent::class, function (MessageSent $event): void {
            $mailer = isset($event->data['mailer']) && is_string($event->data['mailer'])
                ? $event->data['mailer']
                : null;
            EmailDeliveryGuard::recordMessageSent($mailer);
        });

        if (app()->environment('local') && !app()->runningInConsole()) {
    $count = 0;
    $totalMs = 0;

    DB::listen(function (QueryExecuted $query) use (&$count, &$totalMs) {
        $count++;
        $totalMs += $query->time;

        if (request()->is('fasilitas')) {
        Log::info('SIFORA Query Detail', [
            'route' => request()->route()?->getName() ?? 'unmatched',
            'query_number' => $count,
            'duration_ms' => round($query->time, 2),
            'sql' => $query->sql,
        ]);
    }
    });

    app()->terminating(function () use (&$count, &$totalMs) {
        Log::info('SIFORA Performance', [
            'route' => request()->route()?->getName() ?? 'unmatched',
            'query_count' => $count,
            'total_query_ms' => round($totalMs, 2),
        ]);
    });
}
    }
}

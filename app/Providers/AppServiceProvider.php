<?php

namespace App\Providers;

use App\Models\Booking;
use App\Policies\BookingPolicy;
use App\Support\EmailDeliveryGuard;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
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

        // Fail-closed defense-in-depth guard: aborts any non-allowlisted outgoing email before SMTP transport.
        Event::listen(MessageSending::class, function (MessageSending $event): ?bool {
            if (! EmailDeliveryGuard::requiresAllowlist() || EmailDeliveryGuard::isMailFakeActive()) {
                return null;
            }

            $recipients = [];
            foreach (['getTo', 'getCc', 'getBcc'] as $getter) {
                foreach ($event->message->{$getter}() ?? [] as $address) {
                    if (method_exists($address, 'getAddress')) {
                        $recipients[] = $address->getAddress();
                    }
                }
            }

            if ($recipients === []) {
                EmailDeliveryGuard::logBlocked('MessageSendingGuard', null, 'Tidak ada alamat penerima yang valid.');

                return false;
            }

            foreach ($recipients as $recipient) {
                if (! EmailDeliveryGuard::isRecipientAllowed($recipient)) {
                    EmailDeliveryGuard::logBlocked('MessageSendingGuard', $recipient, 'Penerima tidak masuk daftar allowlist email demonstrasi.');

                    return false;
                }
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

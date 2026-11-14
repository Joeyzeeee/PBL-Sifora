<?php

namespace App\Providers;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Booking;
use App\Policies\BookingPolicy;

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

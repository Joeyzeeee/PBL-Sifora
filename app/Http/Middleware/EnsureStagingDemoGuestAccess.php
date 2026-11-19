<?php

namespace App\Http\Middleware;

use App\Support\StagingDemoMode;
use Closure;
use Illuminate\Http\Request;

class EnsureStagingDemoGuestAccess
{
    public function handle(Request $request, Closure $next)
    {
        $demo = app(StagingDemoMode::class);
        if (! $demo->requested()) {
            return $next($request);
        }

        try {
            $demo->assertSafe();
        } catch (\RuntimeException) {
            abort(503, 'Mode pengujian pembayaran staging tidak dikonfigurasi dengan aman.');
        }

        abort_unless($demo->authorized($request), 404);

        return $next($request);
    }
}

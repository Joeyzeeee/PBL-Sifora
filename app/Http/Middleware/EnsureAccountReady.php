<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAccountReady
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->account_status !== 'active') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'identifier' => 'Akun Anda dinonaktifkan atau diblokir. Silakan hubungi administrator kampus/BAU.',
            ]);
        }

        if ($user->hasRole('external') && ! $user->hasVerifiedEmail()) {
            if (! $request->routeIs('verification.*', 'password.change', 'password.update', 'logout')) {
                return redirect()->route('verification.notice');
            }
        }

        if ($user->must_change_password && ! $request->routeIs('password.change', 'password.update', 'logout')) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}


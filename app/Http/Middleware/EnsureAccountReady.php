<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class EnsureAccountReady
{
    public function handle(Request $request,Closure $next)
    {
        $user=$request->user();
        if($user->account_status!=='active') { auth()->logout(); $request->session()->invalidate(); return redirect()->route('login')->withErrors(['identifier'=>'Akun tidak aktif.']); }
        if($user->hasRole('external') && ! $user->hasVerifiedEmail()) return redirect()->route('verification.notice');
        if($user->must_change_password && ! $request->routeIs('password.change','password.update','logout')) return redirect()->route('password.change');
        return $next($request);
    }
}

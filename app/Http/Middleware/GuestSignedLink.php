<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class GuestSignedLink
{
    public function handle(Request $request, Closure $next)
    {
        $expires = $request->query('expires');
        abort_unless(is_string($expires) && ctype_digit($expires), 403);
        abort_unless(URL::hasCorrectSignature($request), 403);

        if (! URL::signatureHasNotExpired($request)) {
            return redirect()->route('guest.track.index')->with(
                'tracking_link_expired',
                'Tautan pribadi telah kedaluwarsa. Minta tautan baru dengan kode pengajuan dan email PIC terdaftar.'
            );
        }

        return $next($request);
    }
}

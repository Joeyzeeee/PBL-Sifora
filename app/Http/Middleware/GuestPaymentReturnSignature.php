<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class GuestPaymentReturnSignature
{
    private const MIDTRANS_QUERY_KEYS = ['order_id', 'status_code', 'transaction_status'];

    public function handle(Request $request, Closure $next)
    {
        $allowed = array_merge(['expires', 'signature'], self::MIDTRANS_QUERY_KEYS);
        abort_if(array_diff(array_keys($request->query()), $allowed) !== [], 403);

        $expires = $request->query('expires');
        abort_unless(is_string($expires) && ctype_digit($expires), 403);
        abort_unless(URL::hasValidSignature($request, true, self::MIDTRANS_QUERY_KEYS), 403);
        abort_unless(URL::signatureHasNotExpired($request), 403);

        return $next($request);
    }
}

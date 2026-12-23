<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Panel admin: selain admin mendapat 404 (keberadaan panel tidak diumumkan). */
class AdminOnly
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->is_admin, 404);

        return $next($request);
    }
}

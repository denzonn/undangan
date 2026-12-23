<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Header keamanan dasar. SAMEORIGIN (bukan DENY) karena thumbnail beranda memuat /preview/{template} dalam iframe
 * satu domain; pratinjau di form memakai srcdoc sehingga tidak terpengaruh. Tanpa CSP penuh: template memakai CDN.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $res = $next($request);
        $res->headers->set('X-Content-Type-Options', 'nosniff');
        $res->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $res->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        if ($request->isSecure()) {
            $res->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $res;
    }
}

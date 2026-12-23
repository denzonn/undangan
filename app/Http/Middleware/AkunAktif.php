<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Pengguna yang diblokir admin langsung dikeluarkan, termasuk bila sesinya masih aktif. */
class AkunAktif
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->blocked_at) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Akun ini dinonaktifkan.']);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class RsvpController extends Controller
{
    public function store(Request $request, string $slug)
    {
        $inv = Invitation::where('slug', $slug)->firstOrFail();
        $selesai = redirect(route('undangan', $inv->slug) . '#rsvp');
        // Honeypot: bot mengisi field tersembunyi; diam-diam diabaikan (seolah berhasil).
        if ($request->filled('website')) {
            return $selesai;
        }
        // Batas per undangan + IP; kiriman identik berturut-turut (klik ganda/spam) hanya dihitung sekali per 10 menit.
        $kunci = 'rsvp:' . $inv->id . '|' . $request->ip();
        abort_if(RateLimiter::tooManyAttempts($kunci, 15), 429, 'Terlalu banyak kiriman, coba lagi nanti.');
        RateLimiter::hit($kunci, 3600);
        $sidik = 'rsvp-dup:' . $inv->id . '|' . $request->ip() . '|' . md5($request->input('name') . $request->input('message'));
        if (!Cache::add($sidik, 1, 600)) {
            return $selesai;
        }
        $v = $request->validate([
            'name' => 'required|string|max:100',
            'status' => 'required|in:hadir,tidak,ragu',
            'guests' => 'nullable|integer|min:1|max:20',
            'message' => 'nullable|string|max:500',
        ]);
        $v['guests'] = $v['guests'] ?? 1;
        $inv->rsvps()->create($v);

        return $selesai;
    }
}

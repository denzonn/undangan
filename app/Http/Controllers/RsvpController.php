<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use Illuminate\Http\Request;

class RsvpController extends Controller
{
    public function store(Request $request, string $slug)
    {
        $inv = Invitation::where('slug', $slug)->firstOrFail();
        $v = $request->validate([
            'name' => 'required|string|max:100',
            'status' => 'required|in:hadir,tidak,ragu',
            'guests' => 'nullable|integer|min:1|max:20',
            'message' => 'nullable|string|max:500',
        ]);
        $v['guests'] = $v['guests'] ?? 1;
        $inv->rsvps()->create($v);

        return redirect(route('undangan', $inv->slug) . '#rsvp');
    }
}

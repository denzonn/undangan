<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Support\Templates;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InvitationController extends Controller
{
    public function home()
    {
        return view('home', ['templates' => Templates::all()]);
    }

    public function create(Request $request)
    {
        $all = Templates::all();
        $tid = $request->query('template', array_key_first($all));
        abort_unless(isset($all[$tid]), 404);

        return view('buat', ['tid' => $tid, 'meta' => $all[$tid]]);
    }

    public function store(Request $request)
    {
        $all = Templates::all();
        $tid = $request->input('template');
        abort_unless(isset($all[$tid]), 404);

        $slug = Str::slug((string) $request->input('slug'));
        $request->merge(['slug' => $slug]);
        $request->validate([
            'slug' => ['required', 'max:60', 'not_in:' . implode(',', config('undangan.reserved')), 'unique:invitations,slug'],
        ], [
            'slug.required' => 'Alamat link wajib diisi.',
            'slug.not_in' => 'Alamat link tidak boleh dipakai.',
            'slug.unique' => 'Alamat link sudah dipakai, pilih yang lain.',
        ]);

        $data = [];
        foreach ($all[$tid]['fields'] as $f) {
            $data[$f['key']] = Templates::clean($f['type'], $request->input($f['key']));
        }

        $inv = Invitation::create([
            'slug' => $slug, 'token' => bin2hex(random_bytes(16)), 'template' => $tid, 'data' => $data,
        ]);

        return redirect()->route('kelola', $inv->token);
    }

    /** Akses kelola lewat token rahasia (belum ada login). */
    public function manage(string $token)
    {
        $inv = Invitation::where('token', $token)->firstOrFail();

        return view('kelola', ['inv' => $inv, 'rsvps' => $inv->rsvps()->latest('id')->get()]);
    }

    /** Contoh template dengan data sample; tidak menyimpan apa pun. */
    public function preview(string $template)
    {
        $all = Templates::all();
        abort_unless(isset($all[$template]), 404);
        $inv = new Invitation(['slug' => 'preview', 'template' => $template, 'data' => Templates::sample($all[$template])]);

        return Templates::render($inv, 'Nama Tamu', true);
    }

    public function show(Request $request, string $slug)
    {
        $inv = Invitation::where('slug', $slug)->firstOrFail();

        return Templates::render($inv, Str::limit(trim((string) $request->query('to')), 100, ''));
    }
}

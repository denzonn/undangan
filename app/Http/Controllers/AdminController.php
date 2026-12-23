<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Rsvp;
use App\Models\User;
use App\Support\Templates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Panel admin (route dilindungi middleware `admin`). */
class AdminController extends Controller
{
    public function index()
    {
        return view('admin.index', ['n' => ['pengguna' => User::count(), 'undangan' => Invitation::count(), 'rsvp' => Rsvp::count()]]);
    }

    public function users()
    {
        return view('admin.users', ['users' => User::withCount('invitations')->orderBy('id')->get()]);
    }

    public function userUpdate(Request $request, User $user)
    {
        $aksi = $request->validate(['aksi' => 'required|in:gratis,premium,jadikan_admin,cabut_admin,blokir,buka_blokir'])['aksi'];
        // Admin tidak boleh mencabut/memblokir dirinya sendiri (mencegah terkunci dari panel).
        if ($user->is($request->user()) && in_array($aksi, ['cabut_admin', 'blokir'], true)) {
            return back()->with('error', 'Anda tidak bisa mencabut admin atau memblokir diri sendiri.');
        }
        match ($aksi) {
            'gratis', 'premium' => $user->forceFill(['plan' => $aksi]),
            'jadikan_admin' => $user->forceFill(['is_admin' => true]),
            'cabut_admin' => $user->forceFill(['is_admin' => false]),
            'blokir' => $user->forceFill(['blocked_at' => now()]),
            'buka_blokir' => $user->forceFill(['blocked_at' => null]),
        };
        $user->save();
        if ($aksi === 'blokir') {
            DB::table('sessions')->where('user_id', $user->id)->delete(); // keluarkan sesi aktifnya
        }

        return back()->with('ok', 'Pengguna diperbarui.');
    }

    public function invitations()
    {
        return view('admin.invitations', ['list' => Invitation::with('user')->withCount('rsvps')->latest('id')->get()]);
    }

    public function invitationDestroy(Invitation $invitation)
    {
        $invitation->hapus();

        return back()->with('ok', 'Undangan dihapus.');
    }

    public function templates()
    {
        $off = DB::table('template_settings')->where('enabled', false)->pluck('template')->all();

        return view('admin.templates', ['templates' => Templates::all(), 'off' => $off]);
    }

    public function templateToggle(string $template)
    {
        abort_unless(isset(Templates::all()[$template]), 404);
        $cur = DB::table('template_settings')->where('template', $template)->value('enabled');
        DB::table('template_settings')->upsert([['template' => $template, 'enabled' => $cur === null ? false : !$cur]], ['template'], ['enabled']);

        return back()->with('ok', 'Pengaturan template disimpan.');
    }
}

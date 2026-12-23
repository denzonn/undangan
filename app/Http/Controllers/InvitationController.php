<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\User;
use App\Support\Paket;
use App\Support\Templates;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvitationController extends Controller
{
    public function home()
    {
        return view('home', ['templates' => Templates::available()]);
    }

    public function create(Request $request)
    {
        $all = Templates::available();
        $tid = $request->query('template', array_key_first($all));
        abort_unless(isset($all[$tid]), 404);
        if ($alasan = Paket::cek($request->user(), $all[$tid])) {
            return redirect()->route('paket')->with('error', $alasan);
        }

        return view('buat', ['tid' => $tid, 'meta' => $all[$tid]]);
    }

    public function store(Request $request)
    {
        $all = Templates::available();
        $tid = $request->input('template');
        abort_unless(isset($all[$tid]), 404);
        if ($alasan = Paket::cek($request->user(), $all[$tid])) {
            return redirect()->route('paket')->with('error', $alasan);
        }

        $slug = Str::slug((string) $request->input('slug'));
        $request->merge(['slug' => $slug]);
        $request->validate([
            'slug' => ['required', 'max:60', 'not_in:' . implode(',', config('undangan.reserved')), 'unique:invitations,slug'],
        ], [
            'slug.required' => 'Alamat link wajib diisi.',
            'slug.not_in' => 'Alamat link tidak boleh dipakai.',
            'slug.unique' => 'Alamat link sudah dipakai, pilih yang lain.',
        ]);

        [$data, $options] = $this->gather($request, $all[$tid], null, $request->user());

        $inv = Invitation::create([
            'slug' => $slug, 'user_id' => $request->user()->id, 'token' => bin2hex(random_bytes(16)), 'template' => $tid, 'data' => $data, 'options' => $options,
        ]);

        return redirect()->route('kelola', $inv->slug)->with('ok', 'Undangan dibuat.');
    }

    /** Undangan milik pengguna login (atau admin); selain itu 403, tidak ada = 404. */
    private function owned(string $slug): Invitation
    {
        $inv = Invitation::where('slug', $slug)->firstOrFail();
        Gate::authorize('manage', $inv);

        return $inv;
    }

    public function dashboard(Request $request)
    {
        $list = $request->user()->invitations()->withCount('rsvps')->latest('id')->get();

        return view('dashboard', ['list' => $list, 'templates' => Templates::all()]);
    }

    /** Form edit: slug dan template tidak bisa diubah. */
    public function edit(string $slug)
    {
        $inv = $this->owned($slug);

        return view('edit', ['inv' => $inv, 'tid' => $inv->template, 'meta' => Templates::all()[$inv->template]]);
    }

    public function update(Request $request, string $slug)
    {
        $inv = $this->owned($slug);
        [$data, $options] = $this->gather($request, Templates::all()[$inv->template], $inv, $inv->user ?? $request->user());

        // File upload lama yang tidak dipakai lagi ikut dihapus.
        $old = collect($inv->data)->flatMap(fn ($v) => Uploads::in($v))->all();
        $inv->update(['data' => $data, 'options' => $options]);
        $new = collect($data)->flatMap(fn ($v) => Uploads::in($v))->all();
        foreach (array_diff($old, $new) as $u) {
            Uploads::delete($u);
        }

        return redirect()->route('kelola', $inv->slug)->with('ok', 'Undangan diperbarui.');
    }

    public function destroy(string $slug)
    {
        $this->owned($slug)->hapus();

        return redirect()->route('dashboard')->with('ok', 'Undangan dihapus.');
    }

    public function manage(string $slug)
    {
        $inv = $this->owned($slug);
        $rsvps = $inv->rsvps()->latest('id')->get();
        $sum = [
            'hadir' => $rsvps->where('status', 'hadir')->count(),
            'tidak' => $rsvps->where('status', 'tidak')->count(),
            'ragu' => $rsvps->where('status', 'ragu')->count(),
            'tamu' => (int) $rsvps->where('status', 'hadir')->sum('guests'),
        ];

        return view('kelola', ['inv' => $inv, 'rsvps' => $rsvps, 'sum' => $sum]);
    }

    /** Moderasi: hapus satu RSVP/ucapan. */
    public function rsvpDestroy(string $slug, int $rsvp)
    {
        $this->owned($slug)->rsvps()->findOrFail($rsvp)->delete();

        return back()->with('ok', 'RSVP dihapus.');
    }

    /** Moderasi: sembunyikan/tampilkan ucapan di undangan tanpa menghapus RSVP. */
    public function rsvpToggle(string $slug, int $rsvp)
    {
        $r = $this->owned($slug)->rsvps()->findOrFail($rsvp);
        $r->update(['hidden' => !$r->hidden]);

        return back()->with('ok', $r->hidden ? 'Ucapan disembunyikan dari undangan.' : 'Ucapan ditampilkan kembali.');
    }

    /** Undangan lama (dibuat dengan token, user_id null): halaman klaim. Setelah diklaim token tidak memberi akses lagi. */
    public function claim(Request $request, string $token)
    {
        $inv = Invitation::where('token', $token)->whereNull('user_id')->firstOrFail();
        if (!$request->user()) {
            session()->put('url.intended', $request->url()); // kembali ke sini setelah login/daftar
        }

        return view('klaim', ['inv' => $inv]);
    }

    public function claimStore(Request $request, string $token)
    {
        // Update bersyarat user_id null: dua klaim bersamaan tidak bisa sama-sama menang.
        $n = Invitation::where('token', $token)->whereNull('user_id')->update(['user_id' => $request->user()->id]);
        abort_unless($n === 1, 404);
        $inv = Invitation::where('token', $token)->firstOrFail();

        // ponytail: klaim tidak dihitung ke batas paket (undangan lama); tambahkan Paket::cek bila perlu.
        return redirect()->route('kelola', $inv->slug)->with('ok', 'Undangan berhasil diklaim.');
    }

    /** Ekspor RSVP ke CSV (UTF-8 + BOM agar Excel membaca benar). */
    public function csv(string $slug)
    {
        $inv = $this->owned($slug);
        $rows = $inv->rsvps()->orderBy('id')->get();
        // Cegah CSV/formula injection: sel berawalan = + - @ tab/CR diberi awalan '.
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;

        return response()->streamDownload(function () use ($rows, $safe) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, ['Nama', 'Status', 'Jumlah tamu', 'Ucapan', 'Waktu'], ',', '"', '');
            foreach ($rows as $r) {
                fputcsv($o, [$safe($r->name), $r->status, $r->guests, $safe($r->message), $r->created_at], ',', '"', '');
            }
            fclose($o);
        }, "rsvp-{$inv->slug}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Contoh template dengan data sample; tidak menyimpan apa pun. */
    public function preview(string $template)
    {
        $all = Templates::all();
        abort_unless(isset($all[$template]), 404);
        $inv = new Invitation(['slug' => 'preview', 'template' => $template, 'data' => Templates::sample($all[$template])]);

        return Templates::render($inv, 'Nama Tamu', true);
    }

    /** Preview langsung dari isi form: dirender lewat clean(), tidak menyimpan data maupun file upload. */
    public function previewLive(Request $request, string $template)
    {
        $all = Templates::all();
        abort_unless(isset($all[$template]), 404);
        $meta = $all[$template];
        $sample = Templates::sample($meta);
        $pending = (array) $request->input('_pending', []); // field yang file-nya baru dipilih: tampilkan sample

        $data = [];
        foreach ($meta['fields'] as $f) {
            $v = Templates::clean($f['type'], $request->input($f['key']));
            $data[$f['key']] = $v === '' && in_array($f['key'], $pending, true) ? $sample[$f['key']] : $v;
        }
        $inv = new Invitation(['slug' => 'preview', 'template' => $template, 'data' => $data, 'options' => $this->options($request, $meta)]);

        return response(Templates::render($inv, 'Nama Tamu', true))->header('X-Robots-Tag', 'noindex');
    }

    public function show(Request $request, string $slug)
    {
        $inv = Invitation::where('slug', $slug)->firstOrFail();

        return Templates::render($inv, Str::limit(trim((string) $request->query('to')), 100, ''));
    }

    /** Opsi tampilan dari form: warna, font, bagian yang dimatikan (sections[kunci] = 0|1). */
    private function options(Request $request, array $meta): array
    {
        $off = collect((array) $request->input('sections'))->filter(fn ($v) => $v === '0')->keys()->all();

        return Templates::cleanOptions([
            'accent' => $request->boolean('accent_default') ? '' : $request->input('opt_accent'),
            'font' => $request->input('opt_font'),
            'off' => $off,
        ], $meta);
    }

    /** Validasi + susun data & opsi dari form (buat dan edit). File upload disimpan di sini, setelah semua validasi lolos. */
    private function gather(Request $request, array $meta, ?Invitation $inv, User $owner): array
    {
        $cfg = config('undangan');
        $paket = $owner->paket();
        $maxG = min($cfg['max_gallery'], $paket['maks_galeri']);
        $img = ['file', 'mimes:jpg,jpeg,png,webp', 'max:' . $cfg['max_image_kb']];
        $rules = [
            'opt_accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'opt_font' => ['nullable', 'in:' . implode(',', array_keys($cfg['fonts']))],
        ];
        $msg = ['opt_accent.regex' => 'Warna harus berformat #RRGGBB.', 'opt_font.in' => 'Font tidak tersedia.'];
        $attr = [];
        $request->merge(['opt_accent' => $request->boolean('accent_default') ? null : $request->input('opt_accent')]);

        foreach ($meta['fields'] as $f) {
            $k = $f['key'];
            $keys = match ($f['type']) {'image' => ["{$k}_file" => $img], 'audio' => ["{$k}_file" => ['file', 'mimes:mp3', 'max:' . $cfg['max_audio_kb']]],
                'list' => ["{$k}_files" => ['array', 'max:' . $maxG], "{$k}_files.*" => $img], default => []};
            foreach ($keys as $name => $r) {
                $rules[$name] = array_merge(['nullable'], $r);
                $attr[$name] = $f['label'];
                $audio = $f['type'] === 'audio';
                $msg["$name.mimes"] = $audio ? ':attribute harus berupa file MP3.' : ':attribute harus berupa gambar JPG, PNG, atau WEBP.';
                $msg["$name.max"] = $audio ? ':attribute maksimal ' . $cfg['max_audio_kb'] / 1024 . ' MB.' : ':attribute maksimal ' . $cfg['max_image_kb'] / 1024 . ' MB per gambar (atau maksimal ' . $maxG . ' gambar).';
                $msg["$name.uploaded"] = ':attribute gagal diunggah (file terlalu besar?).';
                $msg["$name.file"] = ':attribute harus berupa file.';
            }
        }
        $request->validate($rules, $msg, $attr);

        // Musik hanya untuk paket yang mengizinkan (nilai musik yang sudah ada boleh tetap).
        foreach ($meta['fields'] as $f) {
            if ($f['type'] === 'audio' && !$paket['musik']
                && ($request->file("{$f['key']}_file") || (($v = Templates::clean('audio', $request->input($f['key']))) !== '' && $v !== ($inv->data[$f['key']] ?? '')))) {
                throw ValidationException::withMessages(["{$f['key']}_file" => "{$f['label']}: musik hanya tersedia di paket Premium."]);
            }
        }

        $own = $inv ? collect($inv->data)->flatMap(fn ($v) => Uploads::in($v))->all() : [];
        $data = [];
        foreach ($meta['fields'] as $f) {
            $k = $f['key'];
            $v = Templates::clean($f['type'], $request->input($k), $own);
            if (in_array($f['type'], ['image', 'audio']) && ($file = $request->file("{$k}_file"))) {
                $v = Uploads::store($file, $f['type']);
            } elseif ($f['type'] === 'list' && ($files = $request->file("{$k}_files"))) {
                $links = $v === '' ? [] : explode("\n", $v);
                if (count($links) + count($files) > $maxG) {
                    // File yang sudah tersimpan untuk field lain di request ini dibiarkan (nama acak, tidak berbahaya).
                    throw ValidationException::withMessages(["{$k}_files" => "{$f['label']}: maksimal {$maxG} gambar (paket {$paket['label']})."]);
                }
                $v = implode("\n", array_merge($links, array_map(fn ($u) => Uploads::store($u, 'image'), $files)));
            }
            if ($f['type'] === 'list' && $v !== '' && count(explode("\n", $v)) > $maxG) {
                throw ValidationException::withMessages([$k => "{$f['label']}: maksimal {$maxG} gambar (paket {$paket['label']})."]);
            }
            $data[$k] = $v;
        }

        return [$data, $this->options($request, $meta)];
    }
}

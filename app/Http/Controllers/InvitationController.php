<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Support\Templates;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

        [$data, $options] = $this->gather($request, $all[$tid], null);

        $inv = Invitation::create([
            'slug' => $slug, 'token' => bin2hex(random_bytes(16)), 'template' => $tid, 'data' => $data, 'options' => $options,
        ]);

        return redirect()->route('kelola', $inv->token);
    }

    /** Form edit: slug dan template tidak bisa diubah. */
    public function edit(string $token)
    {
        $inv = Invitation::where('token', $token)->firstOrFail();

        return view('edit', ['inv' => $inv, 'tid' => $inv->template, 'meta' => Templates::all()[$inv->template]]);
    }

    public function update(Request $request, string $token)
    {
        $inv = Invitation::where('token', $token)->firstOrFail();
        [$data, $options] = $this->gather($request, Templates::all()[$inv->template], $inv);

        // File upload lama yang tidak dipakai lagi ikut dihapus.
        $old = collect($inv->data)->flatMap(fn ($v) => Uploads::in($v))->all();
        $inv->update(['data' => $data, 'options' => $options]);
        $new = collect($data)->flatMap(fn ($v) => Uploads::in($v))->all();
        foreach (array_diff($old, $new) as $u) {
            Uploads::delete($u);
        }

        return redirect()->route('kelola', $inv->token)->with('ok', 'Undangan diperbarui.');
    }

    /** Akses kelola lewat token rahasia (belum ada login). */
    public function manage(string $token)
    {
        $inv = Invitation::where('token', $token)->firstOrFail();
        $rsvps = $inv->rsvps()->latest('id')->get();
        $sum = [
            'hadir' => $rsvps->where('status', 'hadir')->count(),
            'tidak' => $rsvps->where('status', 'tidak')->count(),
            'ragu' => $rsvps->where('status', 'ragu')->count(),
            'tamu' => (int) $rsvps->where('status', 'hadir')->sum('guests'),
        ];

        return view('kelola', ['inv' => $inv, 'rsvps' => $rsvps, 'sum' => $sum]);
    }

    /** Ekspor RSVP ke CSV (UTF-8 + BOM agar Excel membaca benar). */
    public function csv(string $token)
    {
        $inv = Invitation::where('token', $token)->firstOrFail();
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
    private function gather(Request $request, array $meta, ?Invitation $inv): array
    {
        $cfg = config('undangan');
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
                'list' => ["{$k}_files" => ['array', 'max:' . $cfg['max_gallery']], "{$k}_files.*" => $img], default => []};
            foreach ($keys as $name => $r) {
                $rules[$name] = array_merge(['nullable'], $r);
                $attr[$name] = $f['label'];
                $audio = $f['type'] === 'audio';
                $msg["$name.mimes"] = $audio ? ':attribute harus berupa file MP3.' : ':attribute harus berupa gambar JPG, PNG, atau WEBP.';
                $msg["$name.max"] = $audio ? ':attribute maksimal ' . $cfg['max_audio_kb'] / 1024 . ' MB.' : ':attribute maksimal ' . $cfg['max_image_kb'] / 1024 . ' MB per gambar (atau maksimal ' . $cfg['max_gallery'] . ' gambar).';
                $msg["$name.uploaded"] = ':attribute gagal diunggah (file terlalu besar?).';
                $msg["$name.file"] = ':attribute harus berupa file.';
            }
        }
        $request->validate($rules, $msg, $attr);

        $own = $inv ? collect($inv->data)->flatMap(fn ($v) => Uploads::in($v))->all() : [];
        $data = [];
        foreach ($meta['fields'] as $f) {
            $k = $f['key'];
            $v = Templates::clean($f['type'], $request->input($k), $own);
            if (in_array($f['type'], ['image', 'audio']) && ($file = $request->file("{$k}_file"))) {
                $v = Uploads::store($file, $f['type']);
            } elseif ($f['type'] === 'list' && ($files = $request->file("{$k}_files"))) {
                $links = $v === '' ? [] : explode("\n", $v);
                if (count($links) + count($files) > $cfg['max_gallery']) {
                    // File yang sudah tersimpan untuk field lain di request ini dibiarkan (nama acak, tidak berbahaya).
                    throw ValidationException::withMessages(["{$k}_files" => "{$f['label']}: maksimal {$cfg['max_gallery']} gambar."]);
                }
                $v = implode("\n", array_merge($links, array_map(fn ($u) => Uploads::store($u, 'image'), $files)));
            }
            $data[$k] = $v;
        }

        return [$data, $this->options($request, $meta)];
    }
}

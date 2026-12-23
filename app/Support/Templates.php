<?php

namespace App\Support;

use App\Models\Invitation;
use Illuminate\Support\Facades\DB;

/**
 * Template undangan: resources/templates/<id>/{meta.json,template.html}.
 * Penanda {{key}} diganti nilai ter-escape (bukan Blade, supaya HTML desain apa adanya aman dipakai).
 * Daftar penanda: docs/template-guide.md.
 */
class Templates
{
    const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    /** id => meta */
    public static function all(): array
    {
        $out = [];
        foreach (glob(resource_path('templates/*/meta.json')) as $f) {
            $out[basename(dirname($f))] = json_decode(file_get_contents($f), true);
        }
        return $out;
    }

    /** Template yang boleh dipilih untuk undangan baru (tidak dimatikan admin). Undangan lama tetap dirender lewat all(). */
    public static function available(): array
    {
        $off = DB::table('template_settings')->where('enabled', false)->pluck('template')->all();

        return array_diff_key(self::all(), array_flip($off));
    }

    /** Bersihkan satu nilai form sesuai tipe field. */
    public static function clean(string $type, mixed $v, ?array $own = null): string
    {
        $v = is_scalar($v) ? trim((string) $v) : '';
        // Link http(s), atau URL upload internal. $own = daftar URL upload yang boleh dipertahankan
        // (milik undangan itu sendiri; null = bebas, dipakai untuk preview). Mencegah menunjuk/menghapus file undangan lain.
        $url = fn ($u, $kind = null) => preg_match('#^https?://\S+$#i', $u) ? $u
            : ($kind && Uploads::isInternal($u, $kind) && ($own === null || in_array($u, $own, true)) ? $u : '');
        return match ($type) {
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '',
            'time' => preg_match('/^\d{2}:\d{2}$/', $v) ? $v : '',
            'url' => $url($v),
            'image' => $url($v, 'image'),
            'audio' => $url($v, 'audio'),
            'list' => implode("\n", array_slice(array_filter(array_map(fn ($l) => $url(trim($l), 'image'), explode("\n", $v))), 0, config('undangan.max_gallery'))),
            // agenda: satu baris "JJ:MM | Judul"; maksimal 20 baris
            'agenda' => implode("\n", array_slice(array_filter(array_map(fn ($l) => mb_substr(trim($l), 0, 120), explode("\n", mb_substr($v, 0, 2000)))), 0, 20)),
            default => mb_substr($v, 0, 2000),
        };
    }

    /** Bersihkan opsi tampilan; nilai tidak valid dibuang (warna bukan #RRGGBB, font di luar whitelist, bagian tak dikenal). */
    public static function cleanOptions(mixed $in, array $meta): array
    {
        $in = is_array($in) ? $in : [];
        $accent = (string) ($in['accent'] ?? '');
        $font = (string) ($in['font'] ?? '');
        $off = array_map('strval', array_filter((array) ($in['off'] ?? []), 'is_scalar'));

        return [
            'accent' => preg_match('/^#[0-9a-fA-F]{6}$/', $accent) ? strtolower($accent) : '',
            'font' => isset(config('undangan.fonts')[$font]) ? $font : '',
            'off' => array_values(array_intersect(array_keys($meta['sections'] ?? []), $off)),
        ];
    }

    /** Hapus semua elemen ber-data-section="nama" (beserta isinya) dari HTML template. */
    public static function stripSection(string $html, string $name): string
    {
        $open = '#<(\w+)\b[^>]*\bdata-section="' . preg_quote($name, '#') . '"[^>]*>#';
        while (preg_match($open, $html, $m, PREG_OFFSET_CAPTURE)) {
            [$tag, $start] = [$m[1][0], $m[0][1]];
            $depth = 0;
            $end = strlen($html); // ponytail: tag tak tertutup = buang sampai akhir; template harus rapi
            preg_match_all('#<(/?)' . $tag . '\b[^>]*>#i', $html, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE, $start);
            foreach ($all as $t) {
                $depth += $t[1][0] === '/' ? -1 : 1;
                if ($depth === 0) { $end = $t[0][1] + strlen($t[0][0]); break; }
            }
            $html = substr($html, 0, $start) . substr($html, $end);
        }

        return $html;
    }

    public static function tanggal(string $ymd): string
    {
        $t = strtotime($ymd);
        return $t ? self::HARI[date('w', $t)] . ', ' . date('j', $t) . ' ' . self::BULAN[(int) date('n', $t)] . ' ' . date('Y', $t) : '';
    }

    /** Contoh data template (untuk /preview), sudah dibersihkan lewat clean(). */
    public static function sample(array $meta): array
    {
        $out = [];
        foreach ($meta['fields'] as $f) {
            $out[$f['key']] = self::clean($f['type'], $meta['sample'][$f['key']] ?? '');
        }
        return $out;
    }

    /** $preview: data contoh, form RSVP tidak menyimpan apa pun (action '#'). */
    public static function render(Invitation $inv, string $guest, bool $preview = false): string
    {
        $meta = self::all()[$inv->template];
        $data = $inv->data;
        $e = fn ($s) => e((string) $s);
        $vars = [
            'guest' => $e($guest ?: 'Tamu Undangan'),
            'rsvp_action' => $preview ? '#' : $e(route('rsvp.store', $inv->slug)),
            'csrf' => '<input type="hidden" name="_token" value="' . csrf_token() . '">',
            // Honeypot anti-bot: manusia tidak melihat/mengisinya; RsvpController mengabaikan kiriman yang terisi.
            'honeypot' => '<div style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>',
        ];

        foreach ($meta['fields'] as $f) {
            $k = $f['key'];
            $v = $data[$k] ?? '';
            if ($f['type'] === 'date') {
                $vars[$k] = $e(self::tanggal($v));
                $vars[$k . '_iso'] = $e($v);
            } elseif ($f['type'] === 'list') {
                $vars[$k . '_slides'] = collect(explode("\n", $v))->filter()
                    ->map(fn ($u) => '<div class="swiper-slide"><img src="' . $e($u) . '" alt="" loading="lazy"></div>')->implode('');
            } elseif ($f['type'] === 'agenda') {
                $vars[$k . '_agenda'] = collect(explode("\n", $v))->filter()->map(function ($l) use ($e) {
                    [$jam, $acara] = array_pad(array_map('trim', explode('|', $l, 2)), 2, '');
                    return $acara === '' ? '<div class="agenda-item"><span>' . $e($jam) . '</span></div>'
                        : '<div class="agenda-item"><b>' . $e($jam) . '</b><span>' . $e($acara) . '</span></div>';
                })->implode('');
                $vars[$k] = $e($v);
            } else {
                $vars[$k] = $e($v);
            }
        }

        $first = fn ($type) => collect($meta['fields'])->firstWhere('type', $type)['key'] ?? null;
        $d = $first('date');
        $t = $first('time');
        $vars['countdown_iso'] = $d && ($data[$d] ?? '')
            ? $e($data[$d] . 'T' . (($t && ($data[$t] ?? '')) ? $data[$t] : '00:00') . ':00') : '';

        $vars['ucapan'] = $preview ? '' : $inv->rsvps()->where('hidden', false)->whereNotNull('message')->where('message', '!=', '')->latest('id')->limit(50)->get()
            ->map(fn ($r) => '<div class="ucapan"><b>' . $e($r->name) . '</b><p>' . nl2br($e($r->message)) . '</p></div>')->implode('');

        $opt = self::cleanOptions($inv->options, $meta);
        $html = file_get_contents(resource_path("templates/{$inv->template}/template.html"));
        foreach ($opt['off'] as $sec) {
            $html = self::stripSection($html, $sec);
        }
        $fill = fn ($s) => preg_replace_callback('/\{\{(\w+)\}\}/', fn ($m) => $vars[$m[1]] ?? '', $s);
        $html = $fill($html);

        // Sisipkan opsi tampilan + Open Graph sebelum </head>. Semua nilai di-escape / dari whitelist.
        $head = '';
        $font = config('undangan.fonts')[$opt['font']] ?? null;
        if ($font) {
            $head .= '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=' . $font[2] . '&display=swap">';
        }
        if ($opt['accent'] || $font) {
            $css = ($opt['accent'] ? '--accent:' . $opt['accent'] . ';' : '')
                . ($font ? "--font:'{$font[0]}',{$font[1]};--font-head:'{$font[0]}',{$font[1]};" : '');
            $head .= "<style>:root{{$css}}</style>";
        }
        if ($og = $meta['og'] ?? null) {
            $title = $fill($og['title'] ?? '');
            $desc = $fill($og['description'] ?? '');
            $img = (string) ($data[$og['image'] ?? ''] ?? '');
            $img = $img !== '' && $img[0] === '/' ? url($img) : $img; // WhatsApp butuh URL absolut
            $head .= '<meta name="description" content="' . $desc . '">'
                . '<meta property="og:type" content="website">'
                . '<meta property="og:title" content="' . $title . '">'
                . '<meta property="og:description" content="' . $desc . '">'
                . ($preview ? '' : '<meta property="og:url" content="' . $e(route('undangan', $inv->slug)) . '">')
                . ($img !== '' ? '<meta property="og:image" content="' . $e($img) . '">' : '');
        }
        $pos = stripos($html, '</head>');

        return $head === '' || $pos === false ? $html : substr_replace($html, $head, $pos, 0);
    }
}

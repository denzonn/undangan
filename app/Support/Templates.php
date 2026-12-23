<?php

namespace App\Support;

use App\Models\Invitation;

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

    /** Bersihkan satu nilai form sesuai tipe field. */
    public static function clean(string $type, mixed $v): string
    {
        $v = trim((string) $v);
        $url = fn ($u) => preg_match('#^https?://\S+$#i', $u) ? $u : '';
        return match ($type) {
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '',
            'time' => preg_match('/^\d{2}:\d{2}$/', $v) ? $v : '',
            'url', 'image', 'audio' => $url($v),
            'list' => implode("\n", array_filter(array_map(fn ($l) => $url(trim($l)), explode("\n", $v)))),
            default => mb_substr($v, 0, 2000),
        };
    }

    public static function tanggal(string $ymd): string
    {
        $t = strtotime($ymd);
        return $t ? self::HARI[date('w', $t)] . ', ' . date('j', $t) . ' ' . self::BULAN[(int) date('n', $t)] . ' ' . date('Y', $t) : '';
    }

    public static function render(Invitation $inv, string $guest): string
    {
        $meta = self::all()[$inv->template];
        $data = $inv->data;
        $e = fn ($s) => e((string) $s);
        $vars = [
            'guest' => $e($guest ?: 'Tamu Undangan'),
            'rsvp_action' => $e(route('rsvp.store', $inv->slug)),
            'csrf' => '<input type="hidden" name="_token" value="' . csrf_token() . '">',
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
            } else {
                $vars[$k] = $e($v);
            }
        }

        $first = fn ($type) => collect($meta['fields'])->firstWhere('type', $type)['key'] ?? null;
        $d = $first('date');
        $t = $first('time');
        $vars['countdown_iso'] = $d && ($data[$d] ?? '')
            ? $e($data[$d] . 'T' . (($t && ($data[$t] ?? '')) ? $data[$t] : '00:00') . ':00') : '';

        $vars['ucapan'] = $inv->rsvps()->whereNotNull('message')->where('message', '!=', '')->latest('id')->limit(50)->get()
            ->map(fn ($r) => '<div class="ucapan"><b>' . $e($r->name) . '</b><p>' . nl2br($e($r->message)) . '</p></div>')->implode('');

        $html = file_get_contents(resource_path("templates/{$inv->template}/template.html"));
        return preg_replace_callback('/\{\{(\w+)\}\}/', fn ($m) => $vars[$m[1]] ?? '', $html);
    }
}

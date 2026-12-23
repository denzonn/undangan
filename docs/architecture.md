# Arsitektur

## Alur
```
routes/web.php → InvitationController / RsvpController
  /                      → home.blade.php            (daftar template)
  /buat?template=ID      → buat.blade.php            (form dari meta.json, partials/form.blade.php)
  POST /buat             → validasi (+ upload) → simpan → redirect /kelola/{token}
  POST /preview/{tpl}    → render data form tanpa menyimpan (preview langsung, throttle, CSRF)
  /kelola/{token}        → kelola.blade.php          (link tamu, ringkasan & rekap RSVP)
  /kelola/{token}/edit   → edit.blade.php            (GET form, PUT simpan; slug & template tetap)
  /kelola/{token}/rsvp.csv → unduh RSVP (UTF-8 BOM, anti formula injection)
  /storage/uploads/{file} → UploadController          (cadangan bila symlink public/storage tidak ada)
  /{slug}?to=Nama        → Templates::render()       (template.html + data)
  POST /{slug}/rsvp      → simpan RSVP → redirect /{slug}#rsvp
```

## Database (SQLite, `database/database.sqlite`, lewat migrasi)
- `invitations(id, slug UNIQUE, token UNIQUE, template, data JSON, options JSON null, timestamps)`
  `data` berisi nilai semua field sesuai `meta.json` template-nya. Field gambar/audio/galeri berisi URL: `https://...` atau URL upload relatif `/storage/uploads/<32 hex>.<jpg|png|webp|mp3>`.
  `options` = `{accent: "#rrggbb"|"", font: "kunci"|"", off: ["galeri", ...]}` (dibersihkan `Templates::cleanOptions()`).
- `rsvps(id, invitation_id → invitations, name, status hadir|tidak|ragu, guests, message, timestamps)`

## Template
Satu folder `resources/templates/<id>/`:
- `meta.json`: nama, jenis acara, dan daftar `fields` (`key`, `label`, `type`).
- `template.html`: HTML penuh dengan `{{penanda}}`.

`Templates::render()` mengganti `{{key}}` dengan nilai yang sudah di-escape. Penanda yang tidak dikenal menjadi kosong. Detail penanda ada di `template-guide.md`.

## Upload
`app/Support/Uploads.php`. File divalidasi dari isi sebenarnya (`mimes:`, bukan nama): gambar jpg/png/webp (tanpa SVG) maks 5 MB, audio mp3 maks 10 MB, galeri maks 12 (batas di `config/undangan.php`). Disimpan di disk `public` dengan nama acak 32 hex; ekstensi ditentukan dari isi file. Saat undangan diedit, file yang tidak dipakai lagi dihapus. `clean()` hanya menerima URL upload yang sudah dimiliki undangan itu (`$own`), jadi undangan lain tidak bisa menunjuk atau menghapus file orang lain.
Jalankan `php artisan storage:link` sekali. Bila gagal (Windows tanpa hak admin/Developer Mode), tidak apa-apa: route `/storage/uploads/{file}` melayani file yang sama (hanya nama file acak yang valid, header `nosniff`).

## Opsi tampilan, Open Graph
`Templates::render()`: (1) membuang elemen ber-`data-section="x"` untuk bagian yang dimatikan, (2) mengganti `{{penanda}}`, (3) menyisipkan sebelum `</head>`: `<link>` Google Font (whitelist `config('undangan.fonts')`), `<style>:root{--accent;--font;--font-head}</style>`, dan meta `description` + `og:*` dari `og` di `meta.json` (semua ter-escape; gambar upload dijadikan URL absolut).

## Keamanan (ringkas)
- Input dibersihkan per tipe di `Templates::clean()`; URL hanya `http(s)://`.
- Semua output di-escape dengan `e()`; ucapan tamu di-escape sebelum disisipkan ke halaman.
- Akses kelola = token acak 128-bit di URL. Folder `public/` satu-satunya yang terbuka ke web.
- Preview langsung dirender di `<iframe sandbox="allow-scripts">` (tanpa akses ke halaman induk). CSV: sel berawalan `= + - @` tab/CR diberi awalan `'`.
- CSRF aktif di semua form (`{{csrf}}` di template); rute buat dan RSVP dibatasi `throttle`.
- Query lewat Eloquent (prepared statement).

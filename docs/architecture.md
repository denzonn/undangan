# Arsitektur

## Alur
```
routes/web.php → InvitationController / RsvpController / AuthController / AdminController
  /                      → home.blade.php            (template aktif; publik)
  /paket                 → paket.blade.php           (perbandingan paket + cara upgrade; publik)
  /login /register       → auth/*.blade.php          (guest; throttle ketat) · POST /logout
  /buat?template=ID      → buat.blade.php            (WAJIB LOGIN; cek Paket::cek)
  POST /buat             → validasi (+ upload) → simpan (user_id = pengguna) → redirect /dashboard/{slug}
  POST /preview/{tpl}    → render data form tanpa menyimpan (preview langsung, throttle, CSRF)
  /dashboard             → dashboard.blade.php       (undangan milik pengguna)
  /dashboard/{slug}      → kelola.blade.php          (link tamu, rekap RSVP, moderasi)  [Policy manage]
  /dashboard/{slug}/edit → edit.blade.php            (GET form, PUT simpan; slug & template tetap)
  DELETE /dashboard/{slug}                 → hapus undangan + file upload + RSVP
  /dashboard/{slug}/rsvp.csv               → unduh RSVP (UTF-8 BOM, anti formula injection)
  PATCH|DELETE /dashboard/{slug}/rsvp/{id} → sembunyikan/tampilkan atau hapus satu ucapan
  /kelola/{token}        → klaim.blade.php           (HANYA undangan lama user_id null; POST .../klaim mengisi user_id; setelah itu 404)
  /admin, /admin/{pengguna,undangan,template}      → AdminController (middleware admin = users.is_admin, selain itu 404)
  /storage/uploads/{file} → UploadController          (cadangan bila symlink public/storage tidak ada)
  /{slug}?to=Nama        → Templates::render()       (template.html + data)
  POST /{slug}/rsvp      → honeypot, batas per undangan+IP, simpan RSVP → redirect /{slug}#rsvp
```
Middleware: `auth` + `aktif` (`AkunAktif`: pengguna terblokir dikeluarkan) + `admin` (`AdminOnly`); `SecurityHeaders` untuk seluruh grup web.

## Database (SQLite, `database/database.sqlite`, lewat migrasi)
- `users(id, name, email UNIQUE, password, plan gratis|premium, is_admin, blocked_at null, ...)` (tabel bawaan Laravel + 3 kolom)
- `invitations(id, user_id → users null, slug UNIQUE, token UNIQUE, template, data JSON, options JSON null, timestamps)`
  `user_id` null = undangan lama yang belum diklaim; `token` hanya dipakai untuk klaim.
  `data` berisi nilai semua field sesuai `meta.json` template-nya. Field gambar/audio/galeri berisi URL: `https://...` atau URL upload relatif `/storage/uploads/<32 hex>.<jpg|png|webp|mp3>`.
  `options` = `{accent: "#rrggbb"|"", font: "kunci"|"", off: ["galeri", ...]}` (dibersihkan `Templates::cleanOptions()`).
- `rsvps(id, invitation_id → invitations (cascade), name, status hadir|tidak|ragu, guests, message, hidden, timestamps)`; `hidden` = ucapan tidak tampil di undangan (tetap terhitung di rekap/CSV)
- `template_settings(template PK, enabled)`: hanya template yang dimatikan admin yang punya baris. `Templates::available()` (beranda/buat) menyaringnya; `Templates::all()` (render, edit) tidak, jadi undangan lama tetap tampil.

## Akun, paket, admin
- Autentikasi sesi tulis sendiri (`AuthController`), tanpa package. Login/daftar dibatasi `throttle` (bucket per rute), sesi di-regenerate, pesan login seragam.
- Hak akses: `InvitationPolicy::manage` (pemilik atau admin) lewat `InvitationController::owned()`; bukan pemilik = 403, slug tak ada = 404.
- Paket: batas di `config('undangan.paket')`; template premium ditandai `"premium": true` di `meta.json`. `App\Support\Paket::cek()` dipanggil saat membuka/menyimpan form buat; batas galeri & musik dicek di `InvitationController::gather()` memakai paket pemilik undangan. Admin dianggap premium. Upgrade = admin mengubah `users.plan`.
- Admin: tidak bisa mencabut admin/memblokir dirinya sendiri; memblokir juga menghapus sesi aktif. Admin pertama: `php artisan undangan:admin <email>`.
- Backup: `app/Console/Commands/Backup.php` (`VACUUM INTO` + salin uploads), dijadwalkan di `routes/console.php`.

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
- Akses kelola = akun + Policy (bukan token). Folder `public/` satu-satunya yang terbuka ke web.
- Header (`SecurityHeaders`): `X-Content-Type-Options`, `X-Frame-Options: SAMEORIGIN` (thumbnail beranda = iframe `/preview` satu domain; pratinjau form memakai `srcdoc`), `Referrer-Policy`, HSTS bila HTTPS. Produksi memaksa skema https (`AppServiceProvider`).
- Anti-spam RSVP: honeypot `website`, batas 15 kiriman/jam per undangan+IP, kiriman identik diabaikan 10 menit.
- Preview langsung dirender di `<iframe sandbox="allow-scripts">` (tanpa akses ke halaman induk). CSV: sel berawalan `= + - @` tab/CR diberi awalan `'`.
- CSRF aktif di semua form (`{{csrf}}` di template); rute buat, RSVP, login, daftar dibatasi `throttle`.
- Query lewat Eloquent (prepared statement).

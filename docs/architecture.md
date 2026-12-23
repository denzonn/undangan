# Arsitektur

## Alur
```
routes/web.php → InvitationController / RsvpController
  /                      → home.blade.php            (daftar template)
  /buat?template=ID      → buat.blade.php            (form dari meta.json)
  POST /buat             → validasi → simpan → redirect /kelola/{token}
  /kelola/{token}        → kelola.blade.php          (link tamu, rekap RSVP)
  /{slug}?to=Nama        → Templates::render()       (template.html + data)
  POST /{slug}/rsvp      → simpan RSVP → redirect /{slug}#rsvp
```

## Database (SQLite, `database/database.sqlite`, lewat migrasi)
- `invitations(id, slug UNIQUE, token UNIQUE, template, data JSON, timestamps)`
  `data` berisi nilai semua field sesuai `meta.json` template-nya.
- `rsvps(id, invitation_id → invitations, name, status hadir|tidak|ragu, guests, message, timestamps)`

## Template
Satu folder `resources/templates/<id>/`:
- `meta.json`: nama, jenis acara, dan daftar `fields` (`key`, `label`, `type`).
- `template.html`: HTML penuh dengan `{{penanda}}`.

`Templates::render()` mengganti `{{key}}` dengan nilai yang sudah di-escape. Penanda yang tidak dikenal menjadi kosong. Detail penanda ada di `template-guide.md`.

## Keamanan (ringkas)
- Input dibersihkan per tipe di `Templates::clean()`; URL hanya `http(s)://`.
- Semua output di-escape dengan `e()`; ucapan tamu di-escape sebelum disisipkan ke halaman.
- Akses kelola = token acak 128-bit di URL. Folder `public/` satu-satunya yang terbuka ke web.
- CSRF aktif di semua form (`{{csrf}}` di template); rute buat dan RSVP dibatasi `throttle`.
- Query lewat Eloquent (prepared statement).

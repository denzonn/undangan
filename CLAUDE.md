# Undangan Online

Website undangan online (nikah, kegiatan, dll.). Pengguna memilih template, mengisi form, lalu mendapat link undangan untuk dibagikan. Pemilik proyek menambah template dengan mengirim HTML desain, lalu diubah jadi template.

Dokumentasi: [docs/roadmap.md](docs/roadmap.md) (rencana & status), [docs/architecture.md](docs/architecture.md) (struktur & alur), [docs/template-guide.md](docs/template-guide.md) (cara membuat template).

## Stack & keputusan
- Laravel 13 (PHP 8.3) + SQLite + Tailwind CSS 4 (Vite). Dijalankan di Laragon.
- Tailwind hanya untuk halaman aplikasi (beranda, form, kelola). Halaman undangan adalah HTML template mandiri dan tidak lewat Blade/Tailwind.
- Animasi di template: AOS, Swiper, GSAP lewat CDN. Library lain hanya jika diminta pemilik.
- Mobile-first: undangan hampir selalu dibuka dari HP lewat WhatsApp. Jaga ringan.
- Bahasa UI dan komentar: Indonesia.
- Belum ada akun/login (sengaja ditunda). Akses kelola lewat token rahasia di URL.

## Struktur
- `routes/web.php`: semua route. Route `/{slug}` harus paling bawah (setelah `/preview/{template}`).
- `app/Http/Controllers/InvitationController.php`: beranda (pilih template + thumbnail), form buat, simpan, kelola, tampil undangan, `preview` (data `sample`, tanpa simpan). `RsvpController.php`: simpan RSVP.
- `app/Support/Templates.php`: baca template, `clean()` per tipe field, `render()` ganti `{{penanda}}`.
- `app/Models/{Invitation,Rsvp}.php` + `database/migrations/`.
- `resources/templates/<id>/{meta.json,template.html}`: satu folder = satu template; `meta.json` memuat `fields` dan `sample` (data contoh untuk `/preview/{id}`).
- `resources/views/`: halaman aplikasi (Blade + Tailwind).
- `config/undangan.php`: daftar slug yang dilarang (`reserved`).

## Menjalankan
- Pertama kali: `composer install`, `npm install`, salin `.env.example` ke `.env`, `php artisan key:generate`, buat file kosong `database/database.sqlite`, `php artisan migrate`.
- Laragon: `http://undangan.test` (auto virtual host; `APP_URL` sudah diset). Tanpa Laragon: `php artisan serve`.
- CSS: `npm run build` (sekali) atau `npm run dev` (saat mengubah tampilan).

## Aturan
- Menambah template = tambah folder di `resources/templates/`. Jangan ubah controller/`Templates.php` untuk satu template; kalau butuh tipe field baru, tambahkan di `clean()` dan `render()` untuk semua template.
- Template memakai penanda `{{key}}` buatan sendiri, bukan sintaks Blade. Semua nilai di-escape; URL hanya `http(s)`. Jangan lewati `clean()` dan `e()`.
- Form di template harus menyertakan `{{csrf}}` (CSRF aktif). Rute publik pakai `throttle`.
- Slug baru yang bentrok dengan route harus masuk `config/undangan.php`.
- Sederhana dulu: jangan tambah package/abstraksi tanpa kebutuhan nyata. Tandai jalan pintas yang disengaja dengan komentar `ponytail:`.
- Setelah mengubah logika, uji alur: buat undangan, buka `/<slug>?to=Nama`, kirim RSVP, cek `/kelola/<token>`.

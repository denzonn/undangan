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
- `routes/web.php`: semua route. Route `/{slug}` harus paling bawah (setelah `/preview/{template}`, `/kelola/...`, `/storage/uploads/...`).
- `app/Http/Controllers/InvitationController.php`: beranda, form buat/edit, simpan/update (`gather()` = validasi + upload + opsi), kelola, `csv`, tampil undangan, `preview` (data `sample`) dan `previewLive` (dari isi form, tanpa simpan). `RsvpController.php`: simpan RSVP. `UploadController.php`: layani file upload tanpa symlink.
- `app/Support/Templates.php`: baca template, `clean()` per tipe field, `cleanOptions()`, `render()` (buang `data-section` mati, ganti `{{penanda}}`, sisipkan style opsi + Open Graph). `app/Support/Uploads.php`: simpan/hapus file upload.
- `app/Models/{Invitation,Rsvp}.php` + `database/migrations/`.
- `resources/templates/<id>/{meta.json,template.html}`: satu folder = satu template; `meta.json` memuat `fields`, `sections` (bagian yang bisa dimatikan), `og` (Open Graph) dan `sample` (data contoh untuk `/preview/{id}`).
- `resources/views/`: halaman aplikasi (Blade + Tailwind); `partials/form.blade.php` dipakai form buat & edit (termasuk preview langsung).
- `tests/Feature/Fase3Test.php`: `php artisan test` (upload, clean, edit, opsi, OG, CSV).
- `config/undangan.php`: daftar slug yang dilarang (`reserved`).

## Menjalankan
- Pertama kali: `composer install`, `npm install`, salin `.env.example` ke `.env`, `php artisan key:generate`, buat file kosong `database/database.sqlite`, `php artisan migrate`, `php artisan storage:link` (bila gagal di Windows, abaikan: ada route cadangan untuk file upload).
- Laragon: `http://undangan.test` (auto virtual host; `APP_URL` sudah diset). Tanpa Laragon: `php artisan serve`.
- CSS: `npm run build` (sekali) atau `npm run dev` (saat mengubah tampilan).

## Aturan
- Template wajib memakai `var(--accent)`, `var(--font)`, `var(--font-head)` (default = desain asli), menandai bagian opsional dengan `data-section`, dan mendeklarasikan `sections` + `og` di `meta.json`. JS template harus tahan bila bagian itu dibuang. Lihat `docs/template-guide.md`.
- Upload: validasi dari isi file (bukan ekstensi), tanpa SVG, nama acak; nilai di `data` tetap URL. Jangan longgarkan `Templates::clean()` untuk URL upload (hanya milik undangan itu sendiri).
- Menambah template = tambah folder di `resources/templates/`. Jangan ubah controller/`Templates.php` untuk satu template; kalau butuh tipe field baru, tambahkan di `clean()` dan `render()` untuk semua template.
- Template memakai penanda `{{key}}` buatan sendiri, bukan sintaks Blade. Semua nilai di-escape; URL hanya `http(s)`. Jangan lewati `clean()` dan `e()`.
- Form di template harus menyertakan `{{csrf}}` (CSRF aktif). Rute publik pakai `throttle`.
- Slug baru yang bentrok dengan route harus masuk `config/undangan.php`.
- Sederhana dulu: jangan tambah package/abstraksi tanpa kebutuhan nyata. Tandai jalan pintas yang disengaja dengan komentar `ponytail:`.
- Jalankan `php artisan test` setelah mengubah logika. Uji juga alur: buat undangan (dengan upload), edit, buka `/<slug>?to=Nama`, kirim RSVP, cek `/kelola/<token>`.

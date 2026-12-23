# Roadmap

Status: ✅ selesai · 🔜 berikutnya · ⏳ nanti · 💤 ditunda (belum diputuskan)

## Fase 1: Dasar ✅
- [x] Laravel 13 + Tailwind 4 + SQLite (migrasi `invitations`, `rsvps`)
- [x] Sistem template (`meta.json` + `template.html` dengan `{{penanda}}`)
- [x] Form buat undangan dibuat otomatis dari `meta.json`
- [x] Halaman undangan `/{slug}?to=Nama Tamu`
- [x] RSVP + ucapan
- [x] Halaman kelola lewat token rahasia (`/kelola/{token}`): link per tamu + tombol WhatsApp, rekap RSVP
- [x] Template contoh: Nikah (AOS + Swiper + GSAP, hitung mundur, musik)

## Fase 2: Template ✅
- [ ] Pemilik mengirim HTML desain, diubah jadi template (lihat `template-guide.md`): proses berkelanjutan, tetap terbuka
- [x] Template nikah #2 (`nikah-elegan`), ulang tahun, acara umum/rapat (tipe field baru `agenda`)
- [x] Halaman pilih template dengan thumbnail/preview (`/preview/{template}` memakai data `sample`)

## Fase 3: Kenyamanan pengguna ✅
- [x] Upload foto/musik langsung (atau tetap tempel link): JPG/PNG/WEBP maks 5 MB, MP3 maks 10 MB, galeri maks 12
- [x] Preview langsung saat mengisi form (panel di desktop, tombol "Pratinjau" di HP)
- [x] Edit undangan setelah dibuat (`/kelola/{token}/edit`; slug dan template tetap)
- [x] Opsi per undangan: warna aksen, font (whitelist), matikan/nyalakan bagian
- [x] Meta tag Open Graph + description (preview link di WhatsApp)
- [x] Ekspor RSVP ke CSV + ringkasan hadir/tidak/ragu di halaman kelola

## Fase 4: Akun & produk 💤
Sengaja ditunda; diputuskan setelah template siap.
- [ ] Daftar/login, dashboard daftar undangan per pengguna
- [ ] Hak edit lewat akun (menggantikan token di URL)
- [ ] Pembayaran/paket (opsional)
- [ ] Panel admin untuk pemilik (kelola pengguna & template)

## Keamanan & produksi ⏳
- [x] CSRF di semua form, `throttle` dasar di rute buat dan RSVP
- [ ] Anti-spam lebih ketat (captcha/honeypot) bila perlu
- [ ] Moderasi/hapus ucapan
- [ ] Backup `database/database.sqlite`
- [ ] HTTPS + hosting produksi

## Batas yang diketahui (disengaja)
- Siapa pun bisa membuat undangan (tanpa login) dan memegang token = pemilik. Aman selama token tidak bocor; diganti akun di Fase 4.
- SQLite cukup untuk ribuan undangan; pindah ke MySQL jika trafik tulis tinggi.
- File upload disimpan di disk server (`storage/app/public/uploads`); belum ada kuota per pengguna atau pembersihan file yatim bila undangan dihapus. Link eksternal tetap bisa mati.
- Preview langsung memuat ulang iframe tiap perubahan (cover muncul lagi); foto yang baru dipilih tampil sebagai contoh sampai disimpan.

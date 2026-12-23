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

## Fase 3: Kenyamanan pengguna ⏳
- [ ] Upload foto/musik langsung (sekarang masih tempel link)
- [ ] Preview undangan langsung saat mengisi form
- [ ] Edit undangan setelah dibuat
- [ ] Opsi warna/font per undangan; matikan/nyalakan bagian tertentu
- [ ] Meta tag Open Graph supaya preview link di WhatsApp bagus (judul + foto cover)
- [ ] Ekspor daftar RSVP ke CSV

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
- Gambar/musik masih berupa link eksternal; kalau link mati, gambar hilang.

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

## Fase 4: Akun & produk ✅
- [x] Daftar/login/logout (sesi, password di-hash, throttle ketat), akun dapat diblokir admin
- [x] Dashboard `/dashboard`: daftar undangan per pengguna (kelola, edit, lihat, hapus + konfirmasi; file upload ikut terhapus)
- [x] Hak edit lewat akun (Policy `manage`: pemilik atau admin); undangan lama berbasis token tinggal diklaim lewat `/kelola/{token}`
- [x] Paket gratis/premium (batas undangan, galeri, musik, template premium) dengan upgrade manual lewat admin; satu tempat pemeriksaan: `App\Support\Paket`
- [ ] Pembayaran sungguhan (gateway): **sengaja tidak dikerjakan**: tidak ada kredensial/akun merchant. Nanti cukup memanggil `users.plan = premium` setelah pembayaran sukses; aturan batas tidak perlu diubah
- [x] Panel admin `/admin`: ringkasan, pengguna (paket, admin, blokir), semua undangan, aktif/nonaktif template; admin pertama lewat `php artisan undangan:admin <email>`

## Keamanan & produksi ✅
- [x] CSRF di semua form, `throttle` per rute (bucket terpisah) di rute buat, RSVP, login, daftar
- [x] Anti-spam: honeypot `{{honeypot}}` di keempat template, batas kiriman per undangan+IP, kiriman identik berturut-turut diabaikan (tanpa captcha eksternal)
- [x] Moderasi ucapan: sembunyikan (`rsvps.hidden`) atau hapus dari halaman kelola
- [x] Backup: `php artisan undangan:backup` (database + uploads, simpan N terbaru), terjadwal harian lewat scheduler
- [x] HTTPS paksa di produksi, header keamanan dasar, panduan hosting: `deployment.md`
- [ ] CSP penuh: **sengaja tidak dikerjakan**: template memakai CDN (AOS/Swiper/GSAP/Google Fonts)
- [ ] Verifikasi email & reset password: belum ada (tidak diminta); tambahkan bila pengguna mulai lupa password

## Batas yang diketahui (disengaja)
- Undangan lama (dibuat sebelum ada akun) masih berisi kolom `token`; token hanya untuk klaim sekali. Siapa pun yang memegang token undangan yang belum diklaim bisa mengklaimnya: klaim sebelum link bocor.
- Daftar akun membocorkan bahwa sebuah email sudah terdaftar (pesan "Email sudah terdaftar"); login tidak. Dibatasi throttle.
- Klaim undangan lama tidak dihitung ke batas paket.
- SQLite cukup untuk ribuan undangan; pindah ke MySQL jika trafik tulis tinggi.
- File upload disimpan di disk server (`storage/app/public/uploads`); file ikut terhapus saat undangan dihapus/diedit, tetapi belum ada kuota byte per pengguna (hanya batas jumlah foto per paket). Upload yang gagal di tengah request bisa meninggalkan file yatim. Link eksternal tetap bisa mati.
- Preview langsung memuat ulang iframe tiap perubahan (cover muncul lagi); foto yang baru dipilih tampil sebagai contoh sampai disimpan.

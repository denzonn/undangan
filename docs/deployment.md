# Deployment (produksi)

## Persyaratan hosting
- PHP 8.3+ dengan ekstensi: `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo` (validasi isi upload), `ctype`, `tokenizer`, `xml`, `curl`, `zip`. (`gd` disarankan.)
- Composer dan Node.js 20+ (hanya untuk build; boleh build di komputer lain lalu unggah `public/build`).
- Document root web server = folder `public/`. Folder lain tidak boleh bisa diakses dari web.
- HTTPS (Let's Encrypt/Cloudflare). Aplikasi memaksa skema https saat `APP_ENV=production`.

## Langkah deploy
```bash
git clone <repo> && cd Undangan
composer install --no-dev --optimize-autoloader
npm ci && npm run build            # menghasilkan public/build
cp .env.example .env               # lalu isi (lihat bawah)
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
php artisan storage:link           # bila gagal, route cadangan /storage/uploads melayani file
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan undangan:admin email@anda.com   # buat admin pertama (password ditanya, tidak masuk riwayat shell)
```
Izin tulis untuk user web server pada: `storage/` (semua subfolder), `bootstrap/cache/`, dan `database/` (folder DAN file `database.sqlite`; SQLite butuh menulis file journal di folder yang sama). Contoh: `chown -R www-data:www-data storage bootstrap/cache database && chmod -R u+rwX storage bootstrap/cache database`.

Update berikutnya: `git pull`, `composer install --no-dev -o`, `npm ci && npm run build`, `php artisan migrate --force`, ulangi `config:cache route:cache view:cache` (dan `php artisan view:clear` bila tampilan tidak berubah).

## `.env` produksi
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com
APP_KEY=...                  # dari key:generate
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true   # cookie sesi hanya lewat HTTPS
SESSION_SAME_SITE=lax
LOG_LEVEL=warning
UNDANGAN_KONTAK_UPGRADE="Hubungi admin via WhatsApp 08xx-xxxx-xxxx dengan menyebutkan email akun Anda."
```
`APP_DEBUG=true` di produksi membocorkan isi `.env`; pastikan `false`. Setelah mengubah `.env`, jalankan `php artisan config:cache` lagi. Di belakang proxy/Cloudflare yang meneruskan HTTPS sebagai HTTP, tambahkan trusted proxies bila `request()->isSecure()` salah (header HSTS hanya dikirim bila request dianggap aman).

## Admin dan paket
- Admin pertama: `php artisan undangan:admin email@anda.com` (membuat pengguna baru atau menjadikan pengguna yang ada admin). Opsi `--name=` dan `--password=` tersedia untuk skrip; tanpa `--password` akan ditanya secara tersembunyi.
- Admin mengaktifkan Premium di `/admin/pengguna` setelah pembayaran dikonfirmasi manual. Belum ada gateway pembayaran.

## Backup
`php artisan undangan:backup [--keep=7]` menyalin database (`VACUUM INTO`, konsisten walau sedang dipakai) dan folder uploads ke `storage/backups/<tanggal_jam>/`, lalu menyisakan N terbaru (default `undangan.backup_keep` = 7). Folder itu di-ignore git. **Salinan di server yang sama bukan backup sejati**: sinkronkan `storage/backups` ke tempat lain (rclone, rsync, unduh berkala).

Jadwal:
- Linux (scheduler Laravel; backup harian 02:00 sudah terdaftar di `routes/console.php`): cron tiap menit
  `* * * * * cd /path/ke/proyek && php artisan schedule:run >> /dev/null 2>&1`
- Windows (Task Scheduler): tindakan `php.exe` dengan argumen `artisan undangan:backup`, "Start in" = folder proyek, pemicu harian. Atau tugas tiap menit yang menjalankan `php artisan schedule:run`.

Restore: hentikan akses, salin `database.sqlite` dari folder backup ke `database/` dan isi `uploads/` ke `storage/app/public/uploads/`.

## Header keamanan
Dikirim middleware `SecurityHeaders`: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Strict-Transport-Security` (hanya di HTTPS). CSP penuh tidak dipasang karena template memuat AOS/Swiper/GSAP/Google Fonts dari CDN.

## Kapan pindah ke MySQL
SQLite menulis satu per satu (file dikunci saat menulis). Pertimbangkan MySQL/MariaDB bila: ribuan RSVP masuk bersamaan (mis. banyak undangan viral sekaligus; gejala "database is locked"), hosting mengharuskan banyak proses PHP paralel, atau butuh backup/replikasi bawaan. Langkah: buat database, isi `DB_CONNECTION=mysql` dan kredensial di `.env`, `php artisan migrate --force`, pindahkan data (ekspor/impor tabel), lalu sesuaikan perintah backup (`undangan:backup` saat ini khusus SQLite; gunakan `mysqldump` untuk database).

# Panduan Template

Menambah template = menambah folder `resources/templates/<id>/` berisi `meta.json` dan `template.html`. Tidak ada kode PHP yang perlu diubah. Penanda `{{key}}` adalah sintaks sendiri, bukan Blade.

## Dari HTML desain jadi template
1. Salin HTML desain ke `resources/templates/<id>/template.html`.
2. Ganti teks tetap dengan penanda, misalnya `Budi & Sari` → `{{mempelai_pria}} & {{mempelai_wanita}}`.
3. Daftarkan tiap penanda di `meta.json` agar muncul di form.
4. Aset khusus template (gambar/CSS/JS lokal) belum didukung; sementara pakai link eksternal. Akan ditaruh di `public/templates/<id>/` saat pertama dibutuhkan.
5. Uji: buat undangan lewat `/buat?template=<id>`, buka link-nya.

## meta.json
```json
{
  "name": "Nama Template",
  "type": "Pernikahan",
  "fields": [{"key": "tempat", "label": "Nama tempat", "type": "text"}],
  "sample": {"tempat": "Gedung Contoh"}
}
```

`sample` = data contoh semua field (gambar placeholder dari picsum.photos). Dipakai halaman `/preview/<id>` dan thumbnail di beranda; di preview form RSVP tidak menyimpan apa pun.

## Tipe field
| type | Input form | Penanda yang tersedia |
|---|---|---|
| `text` | satu baris | `{{key}}` |
| `textarea` | beberapa baris | `{{key}}` |
| `date` | tanggal | `{{key}}` (contoh: "Minggu, 14 Februari 2027"), `{{key_iso}}` (2027-02-14) |
| `time` | jam | `{{key}}` (HH:MM) |
| `url`, `image`, `audio` | link `http(s)` | `{{key}}` (kosong jika bukan link valid) |
| `agenda` | beberapa baris, format `JJ:MM \| Judul` | `{{key}}` (teks mentah), `{{key_agenda}}`: deretan `<div class="agenda-item"><b>jam</b><span>acara</span></div>` (maks. 20 baris) |
| `list` | satu link per baris | `{{key_slides}}`: deretan `<div class="swiper-slide"><img></div>` untuk Swiper |

## Penanda khusus (selalu ada)
- `{{guest}}`: nama tamu dari `?to=Nama` (default "Tamu Undangan")
- `{{rsvp_action}}`: alamat `action` untuk form RSVP (POST: `name`, `status` = hadir|tidak|ragu, `guests`, `message`)
- `{{csrf}}`: wajib di dalam form RSVP (input token CSRF)
- `{{ucapan}}`: HTML daftar ucapan yang sudah masuk
- `{{countdown_iso}}`: gabungan field `date` + `time` pertama, siap untuk `new Date(...)`; kosong jika tidak ada tanggal

## Catatan
- Semua nilai sudah di-escape. Jangan menaruh `{{...}}` di dalam `<script>` sebagai kode; pakai atribut `data-*` lalu baca lewat JS (lihat `data-to` di contoh).
- Field kosong menghasilkan teks kosong; sembunyikan bagian yang kosong lewat JS jika perlu (contoh: galeri di `contoh-nikah`).
- Library standar: AOS, Swiper, GSAP via CDN. Template yang ada: `contoh-nikah`, `nikah-elegan`, `ulang-tahun`, `acara-umum` (di `resources/templates/`).
- Bagian opsional dipakai ulang dengan pola yang sama di tiap template: hapus elemen lewat JS bila kosong (`img[src=""]`, `a.btn[href=""]`, galeri tanpa slide).

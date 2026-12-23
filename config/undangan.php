<?php

return [
    // Slug yang tidak boleh dipakai undangan (bentrok dengan route/folder). Tambahkan jika membuat route baru.
    'reserved' => ['buat', 'kelola', 'build', 'storage', 'uploads', 'api', 'up', 'admin', 'login', 'register', 'logout', 'daftar', 'masuk', 'keluar', 'dashboard', 'paket', 'akun', 'index', 'preview', 'edit', 'rsvp', 'klaim', 'hapus'],

    // Font yang boleh dipilih per undangan (whitelist). kunci => [nama keluarga CSS, query Google Fonts]
    'fonts' => [
        'playfair' => ['Playfair Display', 'serif', 'Playfair+Display:wght@400;700'],
        'lora' => ['Lora', 'serif', 'Lora:wght@400;700'],
        'poppins' => ['Poppins', 'sans-serif', 'Poppins:wght@300;400;600'],
        'montserrat' => ['Montserrat', 'sans-serif', 'Montserrat:wght@300;400;600'],
        'dancing' => ['Dancing Script', 'cursive', 'Dancing+Script:wght@400;700'],
    ],

    // Batas upload (KB) dan jumlah foto galeri
    'max_image_kb' => 5120,
    'max_audio_kb' => 10240,
    'max_gallery' => 12,

    // Batas paket. Template bertanda "premium": true di meta.json hanya untuk paket premium.
    // Admin selalu diperlakukan sebagai premium.
    'paket' => [
        'gratis' => ['label' => 'Gratis', 'maks_undangan' => 1, 'maks_galeri' => 4, 'musik' => false],
        'premium' => ['label' => 'Premium', 'maks_undangan' => 20, 'maks_galeri' => 12, 'musik' => true],
    ],

    // Teks cara upgrade di halaman /paket (pembayaran manual; belum ada gateway). Ganti lewat .env.
    'kontak_upgrade' => env('UNDANGAN_KONTAK_UPGRADE', 'Hubungi admin (isi kontak di UNDANGAN_KONTAK_UPGRADE pada file .env) dengan menyebutkan email akun Anda. Setelah pembayaran dikonfirmasi, admin mengaktifkan paket Premium.'),

    // Backup (php artisan undangan:backup): folder tujuan dan jumlah backup terbaru yang disimpan.
    'backup_dir' => storage_path('backups'),
    'backup_keep' => 7,
];

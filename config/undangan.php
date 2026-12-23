<?php

return [
    // Slug yang tidak boleh dipakai undangan (bentrok dengan route/folder). Tambahkan jika membuat route baru.
    'reserved' => ['buat', 'kelola', 'build', 'storage', 'uploads', 'api', 'up', 'admin', 'login', 'register', 'dashboard', 'index', 'preview', 'edit', 'rsvp'],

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
];

<?php

return [

    /*
     * Format NPV: XX.XXX.XXX
     * Dua digit awalan (kode kategori atau kode wilayah provinsi untuk Umum),
     * lalu nomor urut enam digit yang diberi nol di depan.
     * Disimpan tanpa titik di kolom veteran.npv, ditampilkan dengan titik lewat accessor.
     */
    // TODO validasi: Q-17 (panjang nomor urut, urutan per awalan atau global)
    'npv_panjang_nomor_urut' => 6,

    // Disk penyimpanan dokumen unggahan. Lokal memakai disk privat "local".
    'disk_dokumen' => env('DOKUMEN_DISK', 'local'),

    // Tipe dan ukuran berkas unggahan ditetapkan pengembang dan bisa diubah di sini.
    // TODO validasi: A-14
    'dokumen_tipe' => ['pdf', 'jpg', 'jpeg', 'png'],
    // 4 MB karena batas kiriman Vercel sekitar 4,5 MB per permintaan (deploy produksi).
    // php.ini lokal harus mengizinkan lebih besar dari ini (upload_max_filesize, post_max_size).
    'dokumen_maks_kb' => 4096,

    // Batas perbaikan berkas yang dikembalikan (BR-03, FR-022).
    // Hari kerja Senin sampai Jumat. Libur nasional belum dihitung karena PRD tidak menyediakan datanya.
    // TODO validasi: hari libur nasional dan cuti bersama
    'batas_perbaikan_hari_kerja' => 14,

    // Pilihan jumlah baris per halaman pada daftar (DESIGN.md bagian 6).
    'per_halaman' => [15, 30, 50],

];

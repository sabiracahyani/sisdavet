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

];
